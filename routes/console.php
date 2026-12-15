<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Reset completo do ambiente de DESENVOLVIMENTO: derruba os schemas dos órgãos
| (migrate:fresh só limpa o schema central) e recria tudo com dados de demonstração.
*/
Artisan::command('dev:fresh', function () {
    if (app()->isProduction()) {
        $this->error('Bloqueado em produção.');

        return 1;
    }

    $prefixo = config('tenancy.database.prefix');
    $schemas = DB::table('information_schema.schemata')
        ->where('schema_name', 'like', str_replace('_', '\_', $prefixo).'%')
        ->pluck('schema_name');

    foreach ($schemas as $schema) {
        DB::statement("DROP SCHEMA \"{$schema}\" CASCADE");
        $this->line("Schema removido: {$schema}");
    }

    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
})->purpose('Recria o banco central e os schemas dos órgãos (somente dev)');
