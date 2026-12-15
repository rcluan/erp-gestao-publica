<?php

use Illuminate\Support\Facades\Route;

/*
| Rotas do domínio CENTRAL (site institucional da plataforma, painel /admin).
| Restritas aos domínios centrais para não colidirem com as rotas dos órgãos.
*/

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        Route::get('/', fn () => redirect('/admin'));
    });
}
