<?php

namespace Database\Seeders;

use App\Actions\CriarOrgao;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Educacao\Database\Seeders\EducacaoDemoSeeder;

/** Seeder do schema CENTRAL (somente para desenvolvimento/demonstração). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@plataforma.local'],
            ['name' => 'Administrador da Plataforma', 'password' => 'password'],
        );

        $central = config('tenancy.central_domains');
        $base = end($central);

        if (! Tenant::find('demo')) {
            app(CriarOrgao::class)(
                ['id' => 'demo', 'nome' => 'Prefeitura Municipal de Demonstração', 'tipo' => 'prefeitura', 'uf' => 'CE', 'cor_primaria' => '#047857'],
                "demo.{$base}",
                ['assistencia-social', 'educacao'],
                ['name' => 'Administrador Demo', 'email' => 'admin@demo.local', 'password' => 'password'],
            );

            Tenant::find('demo')->run(function () {
                $this->call(DemoOrgaoSeeder::class);
                $this->call(EducacaoDemoSeeder::class);
            });
        }
    }
}
