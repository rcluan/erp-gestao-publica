<?php

use Illuminate\Support\Facades\Route;
use Modules\AssistenciaSocial\Http\Controllers\DocumentosController;

// PDFs do SUAS (abrem em nova aba a partir do painel)
Route::middleware('auth')->prefix('social')->name('social.')->group(function () {
    Route::get('documentos/{tipo}/{id}', [DocumentosController::class, 'documento'])->whereNumber('id')->name('documento');
});
