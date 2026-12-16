<?php

namespace App\Http\Controllers;

use App\Models\DocumentoEmitido;
use Illuminate\Http\Request;

/** Página pública de verificação de autenticidade de documentos emitidos pelo órgão. */
class VerificarDocumentoController
{
    public function __invoke(Request $request, ?string $codigo = null)
    {
        $codigo = $codigo ?? $request->query('codigo');
        $documento = $codigo ? DocumentoEmitido::where('codigo', DocumentoEmitido::normalizarCodigo($codigo))->first() : null;

        return response()->view('documentos.verificar', [
            'orgao' => tenant()->nomeExibicao(),
            'codigo' => $codigo ? DocumentoEmitido::normalizarCodigo($codigo) : null,
            'documento' => $documento,
        ], $codigo && ! $documento ? 404 : 200);
    }
}
