<?php

namespace Modules\AssistenciaSocial\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Roda no schema de cada órgão (via TenantDatabaseSeeder): permissões do módulo. */
class AssistenciaSocialDatabaseSeeder extends Seeder
{
    public const PERMISSOES = [
        'social.familias.gerenciar' => 'Cadastrar e editar pessoas/famílias',
        'social.atendimentos.registrar' => 'Registrar atendimentos e encaminhamentos',
        'social.prontuario.visualizar' => 'Visualizar prontuário SUAS (dado sensível)',
        'social.beneficios.conceder' => 'Conceder benefícios eventuais',
        'social.relatorios.visualizar' => 'Visualizar relatórios e RMA',
    ];

    public function run(): void
    {
        foreach (array_keys(self::PERMISSOES) as $nome) {
            Permission::findOrCreate($nome, 'web');
        }

        Role::findOrCreate('administrador', 'web')->givePermissionTo(array_keys(self::PERMISSOES));
        Role::findOrCreate('tecnico', 'web')->givePermissionTo([
            'social.familias.gerenciar', 'social.atendimentos.registrar', 'social.prontuario.visualizar',
        ]);
        Role::findOrCreate('gestor', 'web')->givePermissionTo(['social.relatorios.visualizar']);
    }
}
