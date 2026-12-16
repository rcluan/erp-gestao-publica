<?php

use App\Actions\ExportarOrgao;
use App\Models\Tenant;
use App\Support\Modulos\Acesso;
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

Artisan::command('orgao:exportar {tenant : Identificador do órgão}', function (string $tenant) {
    $orgao = Tenant::find($tenant);
    if (! $orgao) {
        $this->error("Órgão '{$tenant}' não encontrado.");

        return 1;
    }

    $this->info('Exportando '.$orgao->nome.'...');
    $arquivo = app(ExportarOrgao::class)($orgao);
    $this->info("Pronto: {$arquivo}");
    $this->line('SHA-256: '.strtok(file_get_contents("{$arquivo}.sha256"), ' '));
})->purpose('Exporta todos os dados de um órgão (SQL + CSV + anexos) em um .zip');

Artisan::command('orgaos:sincronizar-acesso {tenant? : Identificador do órgão (todos se omitido)}', function (?string $tenant = null) {
    $orgaos = $tenant ? Tenant::whereKey($tenant)->get() : Tenant::all();

    foreach ($orgaos as $orgao) {
        $r = $orgao->run(fn () => app(Acesso::class)->sincronizar());
        $this->line("{$orgao->id}: {$r['permissoes']} permissão(ões) nova(s); perfis criados: ".($r['perfis'] ? implode(', ', $r['perfis']) : 'nenhum'));
    }
})->purpose('Cria permissões e perfis padrão novos do catálogo nos órgãos (rodar após cada deploy; não altera perfis existentes)');
