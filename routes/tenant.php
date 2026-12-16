<?php

declare(strict_types=1);

use App\Http\Controllers\VerificarDocumentoController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
| Rotas do ÓRGÃO (domínios dos tenants). O painel Filament fica em /app.
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::redirect('/', '/app');

    // Verificação pública de documentos emitidos (sem login)
    Route::get('/verificar/{codigo?}', VerificarDocumentoController::class)
        ->middleware('throttle:30,1')->name('documentos.verificar');
});
