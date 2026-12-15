<?php

use Illuminate\Support\Facades\Route;

/*
| Rotas do domínio CENTRAL (site institucional da plataforma, painel /admin).
| Restritas aos domínios centrais para não colidirem com as rotas dos órgãos.
*/

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        Route::get('/', fn () => redirect('/admin'));

        // Download de exportação de órgão: exige login na plataforma + link assinado e com validade.
        Route::get('/admin/exportacoes/{arquivo}', function (string $arquivo) {
            abort_unless(preg_match('/^[a-z0-9_]+\.zip$/', $arquivo), 404);
            $caminho = storage_path("app/private/exportacoes/{$arquivo}");
            abort_unless(is_file($caminho), 404);

            return response()->download($caminho);
        })->middleware(['auth', 'signed'])->name('exportacoes.download');
    });
}
