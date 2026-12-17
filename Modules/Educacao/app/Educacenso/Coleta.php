<?php

namespace Modules\Educacao\Educacenso;

use App\Models\Endereco;
use App\Models\Pessoa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\GestorEscolar;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\ProfessorTurma;
use Modules\Educacao\Models\Profissional;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Censo;

/**
 * Reúne, por escola, os dados da 1ª etapa do Censo Escolar na data de referência, em
 * forma semântica (independente do leiaute do ano). Cada item traz "_origem" para a crítica
 * apontar onde corrigir.
 *
 * Retorno: list<array{escola: array, turmas: list, pessoas: list, gestores: list, docencias: list, matriculas: list}>
 */
class Coleta
{
    public function coletar(AnoLetivo $ano, ?Collection $escolas = null): array
    {
        $referencia = $ano->dataReferenciaCenso();
        $escolas ??= Escola::with('endereco')->where('ativo', true)->orderBy('nome')->get();

        return $escolas->map(fn (Escola $escola) => $this->daEscola($escola, $ano, $referencia))->all();
    }

    /** Matrículas ativas na data de referência (entraram até ela e não saíram antes dela). */
    public static function matriculasNaReferencia(AnoLetivo $ano, Carbon $referencia)
    {
        return Matricula::where('ano_letivo_id', $ano->id)
            ->where('situacao', '!=', 'cancelada')
            ->whereDate('data_matricula', '<=', $referencia)
            ->where(fn ($q) => $q->whereNull('data_saida')->orWhereDate('data_saida', '>', $referencia));
    }

    private function daEscola(Escola $escola, AnoLetivo $ano, Carbon $referencia): array
    {
        $matriculas = static::matriculasNaReferencia($ano, $referencia)->where('escola_id', $escola->id)
            ->with(['aluno.pessoa.endereco', 'aluno.pessoa.familia.endereco', 'rotas.rota.veiculo', 'rotas.rota.escolar', 'turma'])
            ->orderBy('id')->get();

        $turmas = Turma::with(['serie.componentes', 'professores.profissional.pessoa', 'professores.componente'])
            ->where('escola_id', $escola->id)->where('ano_letivo_id', $ano->id)->where('ativo', true)->orderBy('nome')->get();

        $gestores = GestorEscolar::with('profissional.pessoa')->where('escola_id', $escola->id)->where('ano_letivo_id', $ano->id)->get();

        // Pessoas físicas da escola: cada pessoa uma única vez (gestor, profissional e/ou aluno)
        $pessoas = collect();
        $incluir = function (Pessoa $pessoa, array $papel) use ($pessoas) {
            $pessoas->put($pessoa->id, array_replace_recursive($pessoas->get($pessoa->id) ?? $this->pessoa($pessoa), $papel));
        };
        foreach ($gestores as $g) {
            $incluir($g->profissional->pessoa, $this->profissional($g->profissional));
        }
        foreach ($turmas->flatMap->professores as $pt) {
            $incluir($pt->profissional->pessoa, $this->profissional($pt->profissional));
        }
        foreach ($matriculas as $m) {
            $incluir($m->aluno->pessoa, ['aluno' => true, 'codigo_inep' => $m->aluno->codigo_inep ?: null,
                '_origem' => ['tipo' => 'aluno', 'id' => $m->aluno_id, 'rotulo' => $m->aluno->nome()]]);
        }

        return [
            'escola' => $this->escola($escola, $ano),
            'turmas' => $turmas->map(fn (Turma $t) => $this->turma($t, $matriculas->where('turma_id', $t->id)->count()))->values()->all(),
            'pessoas' => $pessoas->values()->all(),
            'gestores' => $gestores->map(fn (GestorEscolar $g) => [
                'pessoa_id' => $g->profissional->pessoa_id, 'cargo' => $g->cargo, 'criterio_acesso' => $g->criterio_acesso,
                'situacao_funcional' => $g->situacao_funcional,
                '_origem' => ['tipo' => 'gestor', 'id' => $escola->id, 'rotulo' => $g->profissional->nome().' — '.$escola->nome],
            ])->values()->all(),
            'docencias' => $turmas->flatMap(fn (Turma $t) => $t->professores->map(fn (ProfessorTurma $pt) => [
                'pessoa_id' => $pt->profissional->pessoa_id, 'turma_id' => $t->id, 'funcao' => $pt->funcao,
                'situacao_funcional' => $pt->situacao_funcional,
                'disciplinas' => $pt->funcao !== 'docente' ? [] : ($pt->componente
                    ? array_filter([$pt->componente->disciplina_censo])
                    : $t->serie->componentes->pluck('disciplina_censo')->filter()->unique()->values()->all()),
                '_origem' => ['tipo' => 'turma', 'id' => $t->id, 'rotulo' => $pt->profissional->nome().' — turma '.$t->nome],
            ]))->values()->all(),
            'matriculas' => $matriculas->map(fn (Matricula $m) => $this->matricula($m))->values()->all(),
        ];
    }

    private function escola(Escola $e, AnoLetivo $ano): array
    {
        $end = $e->endereco;

        return [
            'codigo_inep' => $e->codigo_inep, 'nome' => $e->nome, 'telefone' => preg_replace('/\D/', '', (string) $e->telefone) ?: null,
            'email' => $e->email, 'zona' => $e->zona, 'dependencia_administrativa' => $e->dependencia_administrativa,
            'situacao_funcionamento' => $e->situacao_funcionamento, 'localizacao_diferenciada' => $e->localizacao_diferenciada,
            ...$this->endereco($end),
            'logradouro' => $end?->logradouro, 'numero' => $end?->numero, 'complemento' => $end?->complemento, 'bairro' => $end?->bairro,
            'ano_letivo_inicio' => $ano->inicio, 'ano_letivo_fim' => $ano->fim,
            '_origem' => ['tipo' => 'escola', 'id' => $e->id, 'rotulo' => $e->nome],
        ];
    }

    private function turma(Turma $t, int $alunos): array
    {
        [$hi, $mi] = array_pad(explode(':', (string) $t->horario_inicio), 2, null);
        [$hf, $mf] = array_pad(explode(':', (string) $t->horario_fim), 2, null);

        return [
            'id' => $t->id, 'codigo_inep' => $t->codigo_inep, 'nome' => $t->nome, 'turno' => $t->turno,
            'mediacao' => $t->mediacao, 'tipo_atendimento' => $t->tipo_atendimento, 'etapa' => $t->etapaCenso(),
            'horario_inicio' => $t->horario_inicio, 'horario_fim' => $t->horario_fim,
            'horario_inicio_hora' => $hi ?: null, 'horario_inicio_minuto' => $mi, 'horario_fim_hora' => $hf ?: null, 'horario_fim_minuto' => $mf,
            'dias_semana' => array_map('intval', $t->dias_semana ?? []),
            'disciplinas' => $t->serie->componentes->pluck('disciplina_censo')->filter()->unique()->values()->all(),
            'componentes_sem_disciplina' => $t->serie->componentes->whereNull('disciplina_censo')->pluck('nome')->all(),
            'quantidade_alunos' => $alunos,
            'tem_docente' => $t->professores->contains('funcao', 'docente'),
            '_origem' => ['tipo' => 'turma', 'id' => $t->id, 'rotulo' => "{$t->nome} — {$t->escola?->nome}"],
        ];
    }

    private function pessoa(Pessoa $p): array
    {
        $residencia = $p->endereco ?? $p->familia?->endereco;

        return [
            'id' => $p->id, 'nome' => $p->nome, 'cpf' => preg_replace('/\D/', '', (string) $p->cpf) ?: null,
            'data_nascimento' => $p->data_nascimento, 'sexo' => $p->sexo, 'raca_cor' => $p->raca_cor,
            'filiacao_declarada' => filled($p->nome_mae) || filled($p->nome_pai), 'nome_mae' => $p->nome_mae, 'nome_pai' => $p->nome_pai,
            'nacionalidade' => $p->nacionalidade, 'pais_nacionalidade' => $p->pais_nacionalidade,
            'municipio_nascimento_ibge' => $p->municipio_nascimento_ibge,
            'possui_deficiencia' => (bool) $p->possui_deficiencia, 'deficiencias' => $p->deficiencias ?? [],
            'email' => $p->email,
            'residencia_cep' => $residencia?->cep ? preg_replace('/\D/', '', $residencia->cep) : null,
            'residencia_municipio_ibge' => $residencia?->municipio_ibge, 'residencia_zona' => $residencia?->zona,
            'aluno' => false, 'profissional' => false, 'codigo_inep' => null,
            '_pessoa_id' => $p->id,
        ];
    }

    private function profissional(Profissional $prof): array
    {
        $prof->loadMissing('formacoes');

        return [
            'profissional' => true, 'codigo_inep' => $prof->codigo_inep ?: null, 'escolaridade' => $prof->escolaridade,
            'formacoes' => $prof->formacoes->map(fn ($f) => $f->only(['nivel', 'curso', 'codigo_curso', 'licenciatura', 'instituicao', 'codigo_ies', 'ano_conclusao']))->all(),
            'formacao_continuada' => $prof->formacao_continuada ?? [],
            '_origem' => ['tipo' => 'profissional', 'id' => $prof->id, 'rotulo' => $prof->nome()],
        ];
    }

    private function matricula(Matricula $m): array
    {
        $rota = $m->rotas->first()?->rota;

        return [
            'pessoa_id' => $m->aluno->pessoa_id, 'turma_id' => $m->turma_id, 'codigo' => $m->codigo,
            'aluno_codigo_inep' => $m->aluno->codigo_inep, 'aee' => (bool) $m->aluno->necessita_atendimento_especializado,
            'transporte_publico' => (bool) $m->utiliza_transporte, 'tem_rota' => $rota !== null,
            'poder_publico_transporte' => $rota?->escolar?->poder_publico,
            'veiculos' => array_values(array_filter([Censo::categoriaVeiculo($rota?->veiculo?->tipo, $rota?->veiculo?->capacidade)])),
            '_origem' => ['tipo' => 'matricula', 'id' => $m->id, 'rotulo' => $m->aluno->nome().' — matrícula '.$m->codigo],
        ];
    }

    private function endereco(?Endereco $end): array
    {
        return ['cep' => $end?->cep ? preg_replace('/\D/', '', $end->cep) : null, 'municipio_ibge' => $end?->municipio_ibge, 'uf' => $end?->uf];
    }
}
