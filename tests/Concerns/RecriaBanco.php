<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Recria o banco de teste a cada teste, incluindo os schemas dos órgãos.
 * (RefreshDatabase não serve: a criação de tenant usa outra conexão e DDL fora da transação.)
 */
trait RecriaBanco
{
    protected function setUpRecriaBanco(): void
    {
        $banco = DB::connection()->getDatabaseName();
        if (! str_ends_with($banco, '_testing')) {
            $this->fail("Recusando recriar o banco '{$banco}': testes só rodam em bancos *_testing.");
        }

        $prefixo = str_replace('_', '\_', config('tenancy.database.prefix'));

        foreach (DB::table('information_schema.schemata')->where('schema_name', 'like', $prefixo.'%')->pluck('schema_name') as $schema) {
            DB::statement("DROP SCHEMA \"{$schema}\" CASCADE");
        }

        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDownRecriaBanco(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
}
