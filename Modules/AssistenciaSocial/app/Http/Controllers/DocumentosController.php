<?php

namespace Modules\AssistenciaSocial\Http\Controllers;

use App\Models\DocumentoEmitido;
use App\Support\Documentos\EmissorDocumentos;
use App\Support\Modulos\Modulos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\BeneficioResource;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Models\Encaminhamento;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;
use Modules\AssistenciaSocial\Models\Prontuario;

/** PDFs do SUAS com checagem de licença, permissão e unidade. */
class DocumentosController
{
    public function __construct(private EmissorDocumentos $emissor) {}

    public function documento(Request $request, string $tipo, int $id)
    {
        abort_unless(Modulos::habilitado('assistencia-social'), 403, 'Módulo não contratado.');
        $user = $request->user();

        return match ($tipo) {
            'prontuario' => $this->prontuario($user, $id),
            'encaminhamento' => $this->encaminhamento($user, $id),
            'scfv-frequencia' => $this->scfvFrequencia($user, $id, (string) $request->query('mes', now()->format('Y-m'))),
            'scfv-participantes' => $this->scfvParticipantes($user, $id),
            'beneficio-recibo' => $this->beneficioRecibo($user, $id),
            default => abort(404),
        };
    }

    private function prontuario($user, int $id)
    {
        abort_unless($user->can('social.prontuario.visualizar'), 403);
        $p = Prontuario::visiveisPara($user)->with([
            'familia.responsavel', 'familia.endereco', 'unidade', 'tecnico', 'membros.pessoa',
            'encaminhamentos' => fn ($q) => $q->orderBy('data'),
            'acompanhamentos' => fn ($q) => $q->with(['acoes', 'tecnico', 'unidade'])->orderBy('inicio'),
            'violacoes' => fn ($q) => $q->with(['pessoa', 'unidade'])->orderBy('data_conhecimento'),
            'medidas' => fn ($q) => $q->with('pessoa')->orderBy('determinada_em'),
            'inscricoesScfv' => fn ($q) => $q->with(['pessoa', 'grupo.unidade'])->orderBy('inscrito_em'),
            'beneficios' => fn ($q) => $q->with(['pessoa', 'tipo'])->orderBy('solicitado_em'),
        ])->findOrFail($id);
        $p->registrarAcesso('imprimir');
        if (! Modulos::habilitado('assistencia-social.beneficios') || ! $user->canAny(BeneficioResource::PERMISSOES)) {
            $p->setRelation('beneficios', collect());
        }

        $atendimentos = $p->atendimentos()->with(['pessoa', 'usuario', 'unidade'])->orderBy('data')->get();

        return $this->emissor->pdf('assistenciasocial::documentos.prontuario', [
            'p' => $p,
            'atendimentos' => $atendimentos,
            'podeLer' => fn (Atendimento $a) => $a->relatoVisivelPara($user),
        ], "Prontuário SUAS nº {$p->numero}", [
            'cabecalho' => [$p->unidade->nome, 'DOCUMENTO SIGILOSO — uso restrito da equipe técnica (LGPD, art. 11)'],
            'arquivo' => 'prontuario-'.str_replace('/', '-', $p->numero),
        ]);
    }

    private function encaminhamento($user, int $id)
    {
        abort_unless($user->canAny(['social.atendimentos.registrar', 'social.prontuario.visualizar']), 403);
        $e = Encaminhamento::visiveisPara($user)->with(['pessoa.endereco', 'pessoa.familia.endereco', 'unidade', 'unidadeDestino', 'usuario'])->findOrFail($id);

        return $this->emissor->pdf('assistenciasocial::documentos.encaminhamento', ['e' => $e], 'Ofício de encaminhamento', [
            'modulo' => 'assistencia-social', 'tipo' => 'encaminhamento', 'referencia' => $e, 'registrar' => true,
            'cabecalho' => [$e->unidade->nome],
            'resumo' => [
                'Encaminhamento' => "nº {$e->id}",
                'Pessoa' => DocumentoEmitido::mascararNome($e->pessoa->nomeExibicao()),
                'Data' => $e->data->format('d/m/Y'),
                'Unidade' => $e->unidade->nome,
            ],
            'arquivo' => "encaminhamento-{$e->id}",
        ]);
    }

    private function grupoScfv($user, int $id, array $permissoes): GrupoScfv
    {
        abort_unless(Modulos::habilitado('assistencia-social.scfv') && $user->canAny($permissoes), 403);

        return GrupoScfv::visiveisPara($user)->with(['unidade', 'orientador', 'tecnico'])->findOrFail($id);
    }

    /** Frequência mensal do grupo: participantes × encontros do mês. */
    private function scfvFrequencia($user, int $id, string $mes)
    {
        $grupo = $this->grupoScfv($user, $id, ['social.scfv.frequencia', 'social.scfv.gerenciar']);
        abort_unless(preg_match('/^\d{4}-\d{2}$/', $mes), 422);
        $inicio = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfMonth();
        $fim = $inicio->copy()->endOfMonth();

        $encontros = $grupo->encontros()->with('presencas')->whereBetween('data', [$inicio, $fim])->orderBy('data')->get();
        $participantes = $grupo->inscricoes()->with('pessoa')
            ->whereDate('inscrito_em', '<=', $fim)
            ->where(fn ($q) => $q->where('situacao', 'ativa')->orWhereDate('desligado_em', '>=', $inicio))
            ->get()->sortBy(fn (InscricaoScfv $i) => $i->pessoa->nomeExibicao())->values();

        return $this->emissor->pdf('assistenciasocial::documentos.scfv-frequencia', [
            'grupo' => $grupo, 'encontros' => $encontros, 'participantes' => $participantes, 'inicio' => $inicio,
        ], 'Frequência mensal — SCFV', [
            'cabecalho' => [$grupo->unidade->nome, "{$grupo->nome} · ".$inicio->translatedFormat('F \\d\\e Y')],
            'paisagem' => $encontros->count() > 8,
            'arquivo' => "scfv-frequencia-{$grupo->id}-{$mes}",
        ]);
    }

    /** Relação de participantes com as situações prioritárias, para conferência e lançamento no SISC. */
    private function scfvParticipantes($user, int $id)
    {
        $grupo = $this->grupoScfv($user, $id, ['social.scfv.gerenciar']);
        $inscricoes = $grupo->ativas()->with('pessoa')->get()->sortBy(fn (InscricaoScfv $i) => $i->pessoa->nomeExibicao())->values();

        return $this->emissor->pdf('assistenciasocial::documentos.scfv-participantes', [
            'grupo' => $grupo, 'inscricoes' => $inscricoes,
        ], 'Relação de participantes — SCFV', [
            'cabecalho' => [$grupo->unidade->nome, 'Contém dados pessoais sensíveis — uso restrito (LGPD, art. 11)'],
            'paisagem' => true,
            'arquivo' => "scfv-participantes-{$grupo->id}",
        ]);
    }

    /** Recibo da entrega do benefício eventual, com verificação pública do documento. */
    private function beneficioRecibo($user, int $id)
    {
        abort_unless(Modulos::habilitado('assistencia-social.beneficios') && $user->canAny(BeneficioResource::PERMISSOES), 403);
        $b = Beneficio::visiveisPara($user)->with(['pessoa.endereco', 'pessoa.familia.endereco', 'tipo', 'unidade', 'decisor', 'entregador'])->findOrFail($id);
        abort_unless($b->situacao === 'entregue', 404, 'O recibo só existe depois da entrega.');

        return $this->emissor->pdf('assistenciasocial::documentos.beneficio-recibo', ['b' => $b], 'Recibo de benefício eventual', [
            'modulo' => 'assistencia-social', 'tipo' => 'beneficio-recibo', 'referencia' => $b, 'registrar' => true,
            'cabecalho' => [$b->unidade->nome],
            'resumo' => [
                'Benefício' => "{$b->tipo->nome} nº {$b->numero()}",
                'Requerente' => DocumentoEmitido::mascararNome($b->pessoa->nomeExibicao()),
                'Entregue em' => $b->entregue_em->format('d/m/Y'),
                'Unidade' => $b->unidade->nome,
            ],
            'arquivo' => "beneficio-recibo-{$b->id}",
        ]);
    }
}
