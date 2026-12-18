<?php

namespace Modules\AssistenciaSocial\Http\Controllers;

use App\Models\DocumentoEmitido;
use App\Support\Documentos\EmissorDocumentos;
use App\Support\Modulos\Modulos;
use Illuminate\Http\Request;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Encaminhamento;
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
        ])->findOrFail($id);
        $p->registrarAcesso('imprimir');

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
}
