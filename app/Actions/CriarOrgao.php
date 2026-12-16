<?php

namespace App\Actions;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Provisiona um órgão completo:
 *  tenant (cria schema + migra + semeia perfis) → domínio → licenças → usuário administrador.
 */
class CriarOrgao
{
    /**
     * @param  array{id?:string, nome:string, tipo?:string, cnpj?:?string, uf?:?string, municipio_ibge?:?string, cor_primaria?:?string, nome_exibicao?:?string}  $dados
     * @param  array<int|string, string|list<string>>  $modulos  slugs de config/modulos.php (todas as funcionalidades)
     *                                                           ou slug => funcionalidades opcionais contratadas
     * @param  array{name:string, email:string, password:string}  $admin
     */
    public function __invoke(array $dados, string $dominio, array $modulos, array $admin): Tenant
    {
        $dados['id'] ??= static::gerarId($dados['nome']);

        // Schema/migrations rodam nos listeners de TenantCreated (fora de transação: DDL).
        $tenant = Tenant::create($dados);

        DB::transaction(function () use ($tenant, $dominio, $modulos) {
            $tenant->domains()->create(['domain' => Str::lower($dominio)]);

            foreach (static::normalizarLicencas($modulos) as $modulo => $recursos) {
                $tenant->modulos()->create(['modulo' => $modulo, 'recursos' => $recursos, 'ativo' => true]);
            }
        });

        $tenant->run(function () use ($admin) {
            $user = User::create($admin + ['ativo' => true]);
            $user->assignRole('administrador');
        });

        return $tenant;
    }

    /**
     * ['educacao', 'saude' => ['x']] → ['educacao' => null, 'saude' => ['x']] (null = todas as funcionalidades).
     *
     * @return array<string, ?list<string>>
     */
    public static function normalizarLicencas(array $modulos): array
    {
        $licencas = [];
        foreach ($modulos as $chave => $valor) {
            is_int($chave) ? $licencas[$valor] = null : $licencas[$chave] = array_values((array) $valor);
        }

        return $licencas;
    }

    /** Id do tenant vira nome do schema (tenant_<id>): só [a-z0-9_]. */
    public static function gerarId(string $nome): string
    {
        return Str::limit(Str::slug($nome, '_'), 40, '');
    }
}
