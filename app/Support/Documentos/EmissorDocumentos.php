<?php

namespace App\Support\Documentos;

use App\Models\DocumentoEmitido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gera PDFs com o cabeçalho white-label do órgão. Documentos oficiais (registrar=true)
 * recebem código de verificação público (/verificar/{codigo}).
 *
 * As views devem estender "documentos.layout" e preencher a seção "conteudo".
 */
class EmissorDocumentos
{
    /**
     * @param  array{modulo?: string, tipo?: string, referencia?: ?Model, resumo?: array<string, mixed>,
     *               cabecalho?: array<int, string>, paisagem?: bool, arquivo?: string, registrar?: bool}  $opcoes
     */
    public function pdf(string $view, array $dados, string $titulo, array $opcoes = []): Response
    {
        $documento = null;
        if ($opcoes['registrar'] ?? false) {
            $ref = $opcoes['referencia'] ?? null;
            $documento = DocumentoEmitido::create([
                'codigo' => DocumentoEmitido::novoCodigo(),
                'modulo' => $opcoes['modulo'] ?? 'core',
                'tipo' => $opcoes['tipo'] ?? Str::slug($titulo),
                'titulo' => $titulo,
                'referencia_type' => $ref?->getMorphClass(),
                'referencia_id' => $ref?->getKey(),
                'resumo' => $opcoes['resumo'] ?? null,
                'emitido_por' => auth()->id(),
            ]);
        }

        $pdf = Pdf::loadView($view, [
            ...$dados,
            'titulo' => $titulo,
            'orgao' => tenant()?->nomeExibicao() ?? config('app.name'),
            'brasao' => $this->brasao(),
            'cabecalho' => $opcoes['cabecalho'] ?? [],
            'documento' => $documento,
            'urlVerificacao' => $documento ? url('/verificar/'.$documento->codigo) : null,
            'emitidoPor' => auth()->user()?->name,
            'emitidoEm' => now(),
        ])->setPaper('a4', ($opcoes['paisagem'] ?? false) ? 'landscape' : 'portrait')
            ->setOption(['isFontSubsettingEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        // "Página X de Y" (o CSS counter(pages) não é suportado pelo dompdf)
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 105, $canvas->get_height() - 42, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.27, 0.27, 0.27]);

        $conteudo = $pdf->output();
        $documento?->update(['hash' => hash('sha256', $conteudo)]);

        $arquivo = ($opcoes['arquivo'] ?? Str::slug($titulo)).'.pdf';

        return response($conteudo, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$arquivo.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Brasão do órgão como data URI (o dompdf não precisa acessar a rede). */
    private function brasao(): ?string
    {
        $caminho = tenant('brasao_path');
        if (! $caminho || ! Storage::disk('branding')->exists($caminho)) {
            return null;
        }

        $mime = Storage::disk('branding')->mimeType($caminho) ?: 'image/png';

        return "data:{$mime};base64,".base64_encode(Storage::disk('branding')->get($caminho));
    }
}
