<?php

namespace App\Support\Modulos;

use App\Models\Perfil;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sincroniza permissões e perfis do catálogo no schema do órgão (tenancy inicializada).
 *
 * - Cria permissões novas do catálogo.
 * - "administrador" recebe sempre todas as permissões.
 * - Perfis padrão são criados apenas se ainda não existirem: depois disso pertencem ao órgão
 *   e nunca são sobrescritos (o órgão pode editá-los na tela de perfis).
 */
class Acesso
{
    /** @return array{permissoes: int, perfis: list<string>} */
    public function sincronizar(): array
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        Modulos::limparCache();

        $novas = 0;
        foreach (array_keys(Modulos::permissoes()) as $nome) {
            $novas += Permission::findOrCreate($nome, 'web')->wasRecentlyCreated ? 1 : 0;
        }

        $admin = Perfil::firstOrCreate(['name' => Perfil::ADMINISTRADOR, 'guard_name' => 'web'],
            ['rotulo' => 'Administrador(a) do órgão', 'descricao' => 'Acesso total às funcionalidades contratadas.', 'modulo' => 'core']);
        $admin->syncPermissions(Permission::where('guard_name', 'web')->get());

        $criados = [];
        foreach (Modulos::perfisPadrao() as $nome => $p) {
            if (Perfil::where('name', $nome)->where('guard_name', 'web')->exists()) {
                continue;
            }
            $perfil = Perfil::create(['name' => $nome, 'guard_name' => 'web', 'rotulo' => $p['rotulo'], 'descricao' => $p['descricao'], 'modulo' => $p['modulo']]);
            $perfil->givePermissionTo($p['permissoes']);
            $criados[] = $nome;
        }

        $registrar->forgetCachedPermissions();

        return ['permissoes' => $novas, 'perfis' => $criados];
    }
}
