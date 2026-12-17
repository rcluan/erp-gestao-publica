<?php

namespace Modules\Educacao\Documentos;

use App\Models\DocumentoEmitido;
use App\Models\User;
use App\Support\Documentos\EmissorDocumentos;
use Illuminate\Support\Carbon;
use Modules\Educacao\Actions\AlimentacaoEscolar;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Aula;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\EstoqueMovimento;
use Modules\Educacao\Models\Frequencia;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Refeicao;
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Services\Rendimento;
use Modules\Educacao\Support\Edu;
use Symfony\Component\HttpFoundation\Response;

/** Documentos escolares e relatórios em PDF. */
class DocumentosEscolares
{
    public function __construct(private EmissorDocumentos $emissor) {}

    public function declaracaoMatricula(Matricula $m): Response
    {
        $m->load(['aluno.pessoa', 'escola.endereco', 'escola.diretor', 'serie', 'turma', 'anoLetivo']);

        return $this->emissor->pdf('educacao::documentos.declaracao-matricula', ['m' => $m], 'Declaração de matrícula', [
            'modulo' => 'educacao', 'tipo' => 'declaracao_matricula', 'referencia' => $m, 'registrar' => true,
            'cabecalho' => $this->cabecalhoEscola($m->escola),
            'resumo' => $this->resumo($m),
            'arquivo' => "declaracao-matricula-{$m->codigo}",
        ]);
    }

    public function boletim(Matricula $m): Response
    {
        $m->load(['aluno.pessoa', 'escola.endereco', 'serie', 'turma', 'anoLetivo.periodos']);
        $r = Rendimento::de($m);

        return $this->emissor->pdf('educacao::documentos.boletim', [
            'm' => $m, 'boletim' => $r->boletim(), 'frequencia' => $r->frequencia(), 'infrequente' => $r->infrequente(),
            'periodos' => $m->anoLetivo->periodos,
        ], 'Boletim escolar', [
            'modulo' => 'educacao', 'tipo' => 'boletim', 'referencia' => $m, 'registrar' => true,
            'cabecalho' => $this->cabecalhoEscola($m->escola),
            'resumo' => $this->resumo($m),
            'arquivo' => "boletim-{$m->codigo}",
        ]);
    }

    public function fichaAluno(Aluno $aluno): Response
    {
        $aluno->load(['pessoa.endereco', 'pessoa.familia.endereco', 'responsavel', 'matriculas' => fn ($q) => $q->with(['escola', 'serie', 'turma', 'anoLetivo'])->orderByDesc('data_matricula')]);
        $atual = $aluno->matriculas->firstWhere('situacao', 'cursando');

        return $this->emissor->pdf('educacao::documentos.ficha-aluno', [
            'aluno' => $aluno, 'pessoa' => $aluno->pessoa,
            'endereco' => $aluno->pessoa->endereco ?? $aluno->pessoa->familia?->endereco,
        ], 'Ficha do aluno', [
            'modulo' => 'educacao', 'tipo' => 'ficha_aluno', 'referencia' => $aluno, 'registrar' => true,
            'cabecalho' => $atual ? $this->cabecalhoEscola($atual->escola) : ['Secretaria de Educação'],
            'resumo' => ['Aluno(a)' => DocumentoEmitido::mascararNome($aluno->nome())],
            'arquivo' => 'ficha-aluno-'.$aluno->id,
        ]);
    }

    /** Histórico escolar do aluno na rede: médias finais por componente e resultado de cada ano. */
    public function historico(Aluno $aluno): Response
    {
        $aluno->load('pessoa');
        $matriculas = $aluno->matriculas()->with(['escola', 'serie', 'anoLetivo.periodos', 'serie.componentes'])
            ->whereIn('situacao', ['aprovado', 'reprovado', 'cursando'])->get()
            ->sortBy(fn (Matricula $m) => $m->anoLetivo->ano)->values();

        $anos = $matriculas->map(function (Matricula $m) {
            $r = Rendimento::de($m);

            return [
                'm' => $m,
                'medias' => $r->boletim()->mapWithKeys(fn ($l) => [$l['componente'] => $l['media']]),
                'frequencia' => $r->frequencia()['percentual'],
            ];
        });
        $componentes = $anos->flatMap(fn ($a) => $a['m']->serie->avaliacao_conceitual ? [] : $a['medias']->keys())->unique()->sort()->values();
        $atual = $matriculas->last();

        return $this->emissor->pdf('educacao::documentos.historico', [
            'aluno' => $aluno, 'anos' => $anos, 'componentes' => $componentes,
        ], 'Histórico escolar', [
            'modulo' => 'educacao', 'tipo' => 'historico', 'referencia' => $aluno, 'registrar' => true,
            'cabecalho' => $atual ? $this->cabecalhoEscola($atual->escola) : ['Secretaria de Educação'],
            'resumo' => ['Aluno(a)' => DocumentoEmitido::mascararNome($aluno->nome()), 'Anos registrados' => $matriculas->map(fn ($m) => $m->anoLetivo->ano)->implode(', ')],

            'arquivo' => 'historico-escolar-'.$aluno->id,
        ]);
    }

    public function listaTurma(Turma $turma): Response
    {
        $turma->load(['escola.endereco', 'serie', 'anoLetivo', 'professores.profissional.pessoa', 'professores.componente']);
        $matriculas = Matricula::with('aluno.pessoa')->where('turma_id', $turma->id)
            ->whereIn('situacao', ['cursando', 'aprovado', 'reprovado'])->get()
            ->sortBy(fn (Matricula $m) => mb_strtolower($m->aluno->nome()))->values();

        return $this->emissor->pdf('educacao::documentos.lista-turma', ['turma' => $turma, 'matriculas' => $matriculas],
            "Relação de alunos — {$turma->nome}", [
                'cabecalho' => $this->cabecalhoEscola($turma->escola),
                'arquivo' => 'lista-turma-'.$turma->id,
            ]);
    }

    public function mapaFrequencia(Turma $turma, string $mes, ?int $componenteId = null): Response
    {
        $turma->load(['escola.endereco', 'serie', 'anoLetivo']);
        $inicio = Carbon::parse("{$mes}-01")->startOfMonth();
        $fim = $inicio->copy()->endOfMonth();

        $aulas = Aula::where('turma_id', $turma->id)->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->when($componenteId, fn ($q) => $q->where('componente_id', $componenteId))
            ->orderBy('data')->get();
        $dias = $aulas->map(fn (Aula $a) => $a->data->format('Y-m-d'))->unique()->values();

        // matricula → dia → [faltas, justificadas]
        $grade = [];
        foreach (Frequencia::whereIn('aula_id', $aulas->pluck('id'))->get() as $f) {
            $aula = $aulas->firstWhere('id', $f->aula_id);
            $dia = $aula->data->format('Y-m-d');
            $grade[$f->matricula_id][$dia] ??= ['faltas' => 0, 'justificadas' => 0];
            if (! $f->presente) {
                $grade[$f->matricula_id][$dia][$f->justificada ? 'justificadas' : 'faltas'] += $aula->quantidade;
            }
        }

        $matriculas = Matricula::with('aluno.pessoa')
            ->where(fn ($q) => $q->where('turma_id', $turma->id)->where('situacao', 'cursando')->orWhereIn('id', array_keys($grade)))
            ->get()->sortBy(fn (Matricula $m) => mb_strtolower($m->aluno->nome()))->values();

        $componente = $componenteId ? Componente::find($componenteId)?->nome : null;

        return $this->emissor->pdf('educacao::documentos.mapa-frequencia', [
            'turma' => $turma, 'matriculas' => $matriculas, 'dias' => $dias, 'grade' => $grade,
            'totais' => Rendimento::frequencias($matriculas->pluck('id'), $inicio->toDateString(), $fim->toDateString(), $componenteId),
            'mes' => $inicio, 'componente' => $componente, 'aulasNoMes' => $aulas->sum('quantidade'),
            'minima' => (float) $turma->anoLetivo->frequencia_minima,
        ], 'Mapa de frequência — '.$turma->nome, [
            'cabecalho' => [...$this->cabecalhoEscola($turma->escola), $this->mes($inicio).($componente ? " · {$componente}" : '')],
            'paisagem' => true,
            'arquivo' => "mapa-frequencia-{$turma->id}-{$mes}",
        ]);
    }

    /** Acompanhamento da condicionalidade de frequência do Bolsa Família no mês. */
    public function frequenciaBolsaFamilia(User $user, ?Escola $escola, string $mes): Response
    {
        $inicio = Carbon::parse("{$mes}-01")->startOfMonth();
        $fim = $inicio->copy()->endOfMonth();

        $matriculas = Matricula::visiveisPara($user)->with(['aluno.pessoa', 'escola', 'turma'])
            ->where('situacao', 'cursando')
            ->when($escola, fn ($q) => $q->where('escola_id', $escola->id))
            ->whereHas('aluno', fn ($q) => $q->where('beneficiario_bolsa_familia', true))
            ->whereHas('anoLetivo', fn ($q) => $q->whereDate('inicio', '<=', $fim)->whereDate('fim', '>=', $inicio))
            ->get();
        $freq = Rendimento::frequencias($matriculas->pluck('id'), $inicio->toDateString(), $fim->toDateString());

        $linhas = $matriculas->map(function (Matricula $m) use ($freq, $fim) {
            $idade = $m->aluno->pessoa->data_nascimento?->diffInYears($fim);
            $idade = $idade !== null ? (int) floor($idade) : null;
            $minima = Edu::frequenciaMinimaBolsaFamilia($idade);
            $f = $freq->get($m->id);

            return [
                'm' => $m, 'idade' => $idade, 'minima' => $minima, 'f' => $f,
                'situacao' => match (true) {
                    $minima === null => 'Fora da faixa etária',
                    $f === null || $f['percentual'] === null => 'Sem registro',
                    $f['percentual'] < $minima => 'Abaixo do mínimo',
                    default => 'Regular',
                },
            ];
        })->sortBy([fn ($a, $b) => ($b['situacao'] === 'Abaixo do mínimo') <=> ($a['situacao'] === 'Abaixo do mínimo'),
            fn ($a, $b) => strcmp(mb_strtolower($a['m']->aluno->nome()), mb_strtolower($b['m']->aluno->nome()))])->values();

        return $this->emissor->pdf('educacao::documentos.bolsa-familia', ['linhas' => $linhas, 'mes' => $inicio],
            'Frequência escolar — beneficiários do Bolsa Família', [
                'cabecalho' => [$escola?->nome ?? 'Rede municipal de ensino', 'Referência: '.$this->mes($inicio)],
                'paisagem' => true,
                'arquivo' => "frequencia-bolsa-familia-{$mes}",
            ]);
    }

    /** Matrículas ativas por escola e série, com vagas e ocupação. */
    public function quantitativo(User $user, ?Escola $escola): Response
    {
        $ano = AnoLetivo::corrente();
        $escolas = Escola::visiveisPara($user)->where('ativo', true)
            ->when($escola, fn ($q) => $q->whereKey($escola->id))
            ->with(['turmas' => fn ($q) => $q->where('ano_letivo_id', $ano?->id)->where('ativo', true)->with('serie')->withCount('matriculasAtivas')])
            ->orderBy('nome')->get();

        $semTurma = Matricula::visiveisPara($user)->where('ano_letivo_id', $ano?->id)->where('situacao', 'cursando')->whereNull('turma_id')
            ->selectRaw('escola_id, count(*) as total')->groupBy('escola_id')->pluck('total', 'escola_id');

        return $this->emissor->pdf('educacao::documentos.quantitativo', ['escolas' => $escolas, 'ano' => $ano, 'semTurma' => $semTurma],
            'Quantitativo de matrículas e vagas', [
                'cabecalho' => [$escola?->nome ?? 'Rede municipal de ensino', 'Ano letivo '.($ano?->ano ?? '—')],
                'arquivo' => 'quantitativo-matriculas',
            ]);
    }

    private function mes(Carbon $data): string
    {
        $texto = $data->translatedFormat('F \d\e Y');

        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }

    public function listaRota(Rota $rota): Response
    {
        $rota->load(['veiculo', 'motorista', 'escolas', 'escolar.anoLetivo']);
        $alunos = $rota->alunosAtivos()->with(['matricula.aluno.pessoa', 'matricula.aluno.responsavel', 'matricula.escola', 'matricula.turma'])->get()
            ->sortBy(fn ($a) => [mb_strtolower((string) $a->ponto_embarque), mb_strtolower($a->matricula->aluno->nome())])->values();

        return $this->emissor->pdf('educacao::documentos.lista-rota', ['rota' => $rota, 'alunos' => $alunos],
            "Rota {$rota->codigo} — {$rota->nome}", [
                'cabecalho' => ['Transporte escolar', 'Ano letivo '.$rota->escolar->anoLetivo->ano.' · Turno '.mb_strtolower(Edu::TURNOS[$rota->turno] ?? $rota->turno)],
                'arquivo' => 'rota-'.$rota->codigo,
            ]);
    }

    /** Rotas, ocupação, quilometragem, pendências e alunos sem rota no ano letivo corrente. */
    public function transporte(User $user): Response
    {
        $ano = AnoLetivo::corrente();
        $rotas = Rota::with(['veiculo', 'motorista', 'escolas', 'escolar'])->withCount('alunosAtivos')
            ->doAno($ano)->where('ativo', true)->orderBy('codigo')->get();

        $transportados = Matricula::where('ano_letivo_id', $ano?->id)->where('situacao', 'cursando')->whereHas('rotas')
            ->with(['aluno.pessoa.endereco', 'aluno.pessoa.familia.endereco'])->get();
        $residenciaRural = $transportados->filter(fn (Matricula $m) => ($m->aluno->pessoa->endereco ?? $m->aluno->pessoa->familia?->endereco)?->zona === 'rural')->count();

        $semRota = $ano ? app(TransporteEscolar::class)->semRota($ano, Matricula::visiveisPara($user))
            ->with(['aluno.pessoa', 'escola', 'turma'])->get()->sortBy(fn (Matricula $m) => mb_strtolower($m->aluno->nome()))->values() : collect();

        return $this->emissor->pdf('educacao::documentos.transporte', [
            'rotas' => $rotas, 'transportados' => $transportados->count(), 'residenciaRural' => $residenciaRural,
            'semRota' => $semRota, 'pendencias' => $ano ? app(TransporteEscolar::class)->pendencias($ano) : collect(),
        ], 'Relatório do transporte escolar', [
            'cabecalho' => ['Rede municipal de ensino', 'Ano letivo '.($ano?->ano ?? '—')],
            'paisagem' => true,
            'arquivo' => 'transporte-escolar',
        ]);
    }

    public function cardapio(Cardapio $cardapio): Response
    {
        $cardapio->load(['itens', 'nutricionista']);
        $refeicoes = collect(Edu::REFEICOES)->only($cardapio->itens->pluck('refeicao')->unique())->all();

        return $this->emissor->pdf('educacao::documentos.cardapio', [
            'cardapio' => $cardapio, 'refeicoes' => $refeicoes,
            'grade' => $cardapio->itens->groupBy(fn ($i) => $i->refeicao.'|'.$i->dia_semana),
        ], 'Cardápio da alimentação escolar', [
            'cabecalho' => ['Programa Nacional de Alimentação Escolar (PNAE)', $cardapio->nome],
            'paisagem' => true,
            'arquivo' => 'cardapio-'.$cardapio->id,
        ]);
    }

    public function estoque(?int $escolaId): Response
    {
        $escola = $escolaId ? Escola::find($escolaId) : null;

        return $this->emissor->pdf('educacao::documentos.estoque', [
            'saldos' => app(AlimentacaoEscolar::class)->saldos($escolaId),
        ], 'Posição de estoque de gêneros alimentícios', [
            'cabecalho' => [$escola?->nome ?? 'Almoxarifado central da Secretaria de Educação', 'Posição em '.now()->format('d/m/Y H:i')],
            'arquivo' => 'estoque-'.($escolaId ?? 'central'),
        ]);
    }

    /** Compras com recurso do PNAE no ano: total, agricultura familiar e meta legal. */
    public function agriculturaFamiliar(AnoLetivo $ano): Response
    {
        $compras = EstoqueMovimento::with(['fornecedor', 'genero'])
            ->where('tipo', 'entrada')->where('fonte', 'pnae')->whereYear('data', $ano->ano)
            ->get()->groupBy(fn (EstoqueMovimento $m) => $m->fornecedor_id ?? 0)
            ->map(fn ($itens) => [
                'fornecedor' => $itens->first()->fornecedor,
                'valor' => (float) $itens->sum('valor_total'),
                'entregas' => $itens->count(),
            ])->sortByDesc('valor')->values();

        return $this->emissor->pdf('educacao::documentos.agricultura-familiar', [
            'indicador' => app(AlimentacaoEscolar::class)->agriculturaFamiliar($ano), 'compras' => $compras, 'ano' => $ano,
        ], 'PNAE — aquisições da agricultura familiar', [
            'cabecalho' => ['Secretaria de Educação · Alimentação escolar', 'Exercício '.$ano->ano],
            'arquivo' => 'pnae-agricultura-familiar-'.$ano->ano,
        ]);
    }

    /** Refeições servidas no mês por escola, com média diária e atendimento per capita. */
    public function refeicoes(User $user, ?Escola $escola, string $mes): Response
    {
        $inicio = Carbon::parse("{$mes}-01")->startOfMonth();
        $fim = $inicio->copy()->endOfMonth();
        $escolas = Escola::visiveisPara($user)->where('ativo', true)->when($escola, fn ($q) => $q->whereKey($escola->id))->orderBy('nome')->get();

        $registros = Refeicao::whereIn('escola_id', $escolas->pluck('id'))->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])->get();
        $ano = AnoLetivo::corrente();
        $alunos = Matricula::where('ano_letivo_id', $ano?->id)->where('situacao', 'cursando')->whereIn('escola_id', $escolas->pluck('id'))
            ->selectRaw('escola_id, count(*) as total')->groupBy('escola_id')->pluck('total', 'escola_id');

        $linhas = $escolas->map(function (Escola $e) use ($registros, $alunos) {
            $daEscola = $registros->where('escola_id', $e->id);
            $dias = $daEscola->pluck('data')->map->format('Y-m-d')->unique()->count();

            return [
                'escola' => $e,
                'porRefeicao' => $daEscola->groupBy('refeicao')->map->sum('quantidade'),
                'total' => (int) $daEscola->sum('quantidade'),
                'dias' => $dias,
                'alunos' => (int) ($alunos[$e->id] ?? 0),
            ];
        });

        return $this->emissor->pdf('educacao::documentos.refeicoes', [
            'linhas' => $linhas, 'refeicoes' => collect(Edu::REFEICOES)->only($registros->pluck('refeicao')->unique())->all(),
        ], 'Refeições servidas', [
            'cabecalho' => [$escola?->nome ?? 'Rede municipal de ensino', 'Referência: '.$this->mes($inicio)],
            'paisagem' => true,
            'arquivo' => "refeicoes-{$mes}",
        ]);
    }

    /** Alunos com restrição alimentar ou necessidade especial (para cardápios adaptados). */
    public function restricoesAlimentares(User $user, ?Escola $escola): Response
    {
        $matriculas = Matricula::visiveisPara($user)->with(['aluno.pessoa', 'escola', 'turma'])
            ->where('situacao', 'cursando')->where('ano_letivo_id', AnoLetivo::corrente()?->id)
            ->when($escola, fn ($q) => $q->where('escola_id', $escola->id))
            ->whereHas('aluno', fn ($q) => $q->whereNotNull('restricoes_alimentares')->where('restricoes_alimentares', '!=', ''))
            ->get()->sortBy([fn ($a, $b) => strcmp($a->escola->nome, $b->escola->nome), fn ($a, $b) => strcmp($a->aluno->nome(), $b->aluno->nome())])->values();

        return $this->emissor->pdf('educacao::documentos.restricoes', ['matriculas' => $matriculas],
            'Alunos com restrições alimentares', [
                'cabecalho' => [$escola?->nome ?? 'Rede municipal de ensino', 'Uso restrito: alimentação escolar e direção da escola'],
                'arquivo' => 'restricoes-alimentares',
            ]);
    }

    /** @return array<int, string> */
    private function cabecalhoEscola(?Escola $escola): array
    {
        if (! $escola) {
            return [];
        }
        $e = $escola->endereco;
        $endereco = $e ? trim(collect([$e->logradouro, $e->numero, $e->bairro, $e->municipio ? "{$e->municipio}/{$e->uf}" : null])->filter()->implode(', ')) : null;

        return array_values(array_filter([
            $escola->nome.($escola->codigo_inep ? " — INEP {$escola->codigo_inep}" : ''),
            $endereco,
        ]));
    }

    private function resumo(Matricula $m): array
    {
        return [
            'Aluno(a)' => DocumentoEmitido::mascararNome($m->aluno->nome()),
            'Matrícula' => $m->codigo,
            'Escola' => $m->escola->nome,
            'Ano letivo' => (string) $m->anoLetivo->ano,
        ];
    }
}
