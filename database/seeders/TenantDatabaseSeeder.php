<?php

namespace Database\Seeders;

use App\Support\Modulos\Acesso;
use Illuminate\Database\Seeder;

/**
 * Executado em cada órgão novo (schema do tenant): permissões e perfis padrão do catálogo
 * (config/modulos.php) e os dados de referência de cada módulo implementado.
 */
class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(Acesso::class)->sincronizar();

        foreach (config('modulos') as $modulo) {
            $pacote = $modulo['pacote'] ?? null;
            $seeder = "Modules\\{$pacote}\\Database\\Seeders\\{$pacote}DatabaseSeeder";
            if ($pacote && class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
