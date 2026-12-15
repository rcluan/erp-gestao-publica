<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Executado em cada órgão novo (schema do tenant): perfis e permissões base.
 * Módulos acrescentam suas permissões nos próprios seeders.
 */
class TenantDatabaseSeeder extends Seeder
{
    public const PERMISSOES_CORE = [
        'usuarios.gerenciar' => 'Gerenciar usuários e perfis',
        'unidades.gerenciar' => 'Gerenciar unidades organizacionais',
        'auditoria.visualizar' => 'Visualizar trilha de auditoria',
        'configuracoes.gerenciar' => 'Gerenciar configurações do órgão',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSOES_CORE) as $nome) {
            Permission::findOrCreate($nome, 'web');
        }

        Role::findOrCreate('administrador', 'web')->syncPermissions(Permission::all());
        Role::findOrCreate('gestor', 'web')->syncPermissions(['auditoria.visualizar']);
        Role::findOrCreate('tecnico', 'web');
        Role::findOrCreate('consulta', 'web');

        // Permissões dos módulos implementados
        foreach (config('modulos') as $modulo) {
            $pacote = $modulo['pacote'] ?? null;
            $seeder = "Modules\\{$pacote}\\Database\\Seeders\\{$pacote}DatabaseSeeder";
            if ($pacote && class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
