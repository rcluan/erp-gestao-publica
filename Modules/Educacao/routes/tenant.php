<?php

use Illuminate\Support\Facades\Route;
use Modules\Educacao\Http\Controllers\DocumentosController;

// Documentos e relatórios em PDF (abrem em nova aba a partir do painel)
Route::middleware('auth')->prefix('educacao')->name('educacao.')->group(function () {
    Route::get('documentos/{tipo}/{id}', [DocumentosController::class, 'documento'])->whereNumber('id')->name('documento');
    Route::get('relatorios/{tipo}', [DocumentosController::class, 'relatorio'])->name('relatorio');
});
