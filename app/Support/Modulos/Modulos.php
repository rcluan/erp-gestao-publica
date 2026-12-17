<?php

namespace App\Support\Modulos;

use App\Models\Tenant;

/**
 * Catálogo de módulos/funcionalidades e licença do órgão atual.
 *
 * Chaves aceitas em habilitado(): "educacao" (módulo) ou "educacao.transporte" (funcionalidade).
 */
class Modulos
{
    /** @var array<string, array{rotulo: string, modulo: string, recurso: string}>|null */
    private static ?array $permissoes = null;

    /** @return array<string, array> */
    public static function catalogo(): array
    {
        return config('modulos', []);
    }

    /** Opções para selects: slug => nome (somente módulos não-core). */
    public static function opcoesLicenciaveis(): array
    {
        return collect(static::catalogo())
            ->reject(fn ($m) => $m['core'] ?? false)
            ->map(fn ($m, $slug) => $m['nome'].(($m['pacote'] ?? null) ? '' : ' (em breve)'))
            ->all();
    }

    /** @return array<string, array{nome: string, obrigatorio?: bool, permissoes?: array<string, string>}> */
    public static function recursos(string $modulo): array
    {
        return static::catalogo()[$modulo]['recursos'] ?? [];
    }

    /** Funcionalidades contratáveis à parte (não obrigatórias): slug => nome. */
    public static function recursosOpcionais(string $modulo): array
    {
        return collect(static::recursos($modulo))->reject(fn ($r) => $r['obrigatorio'] ?? false)->map(fn ($r) => $r['nome'])->all();
    }

    /** Todas as permissões do catálogo com o módulo/funcionalidade de origem. */
    public static function permissoes(): array
    {
        return static::$permissoes ??= collect(static::catalogo())->flatMap(
            fn ($m, $modulo) => collect($m['recursos'] ?? [])->flatMap(
                fn ($r, $recurso) => collect($r['permissoes'] ?? [])->map(fn ($rotulo) => ['rotulo' => $rotulo, 'modulo' => $modulo, 'recurso' => $recurso])
            )
        )->all();
    }

    public static function limparCache(): void
    {
        static::$permissoes = null;
    }

    /** O órgão atual (tenancy inicializada) pode usar o módulo ou a funcionalidade? */
    public static function habilitado(string $chave): bool
    {
        [$modulo, $recurso] = array_pad(explode('.', $chave, 2), 2, null);

        if (static::catalogo()[$modulo]['core'] ?? false) {
            return true;
        }

        $tenant = tenant();
        if (! $tenant instanceof Tenant || ! $tenant->ativo) {
            return false;
        }
        if (! $tenant->temModulo($modulo)) {
            return $recurso !== null && static::incluidoPorOutraLicenca("{$modulo}.{$recurso}");
        }
        if ($recurso === null) {
            return true;
        }

        $definicao = static::recursos($modulo)[$recurso] ?? null;
        if ($definicao === null) {
            return false;
        }

        return ($definicao['obrigatorio'] ?? false) || $tenant->temRecurso($modulo, $recurso);
    }

    /** O órgão usa alguma parte do módulo (licença própria ou funcionalidade incluída por outro módulo)? */
    public static function emUso(string $modulo): bool
    {
        return static::habilitado($modulo)
            || collect(static::recursos($modulo))->keys()->contains(fn ($r) => static::habilitado("{$modulo}.{$r}"));
    }

    /** Alguma funcionalidade licenciada de outro módulo "inclui" esta? (ex.: educacao.transporte → frota.cadastros) */
    private static function incluidoPorOutraLicenca(string $chave): bool
    {
        static $avaliando = [];
        if (isset($avaliando[$chave])) {
            return false; // evita ciclo de inclusões
        }
        $avaliando[$chave] = true;

        try {
            foreach (static::catalogo() as $modulo => $m) {
                foreach ($m['recursos'] ?? [] as $recurso => $r) {
                    if (in_array($chave, $r['inclui'] ?? [], true) && static::habilitado("{$modulo}.{$recurso}")) {
                        return true;
                    }
                }
            }

            return false;
        } finally {
            unset($avaliando[$chave]);
        }
    }

    /** A permissão pertence a uma funcionalidade licenciada? (permissões fora do catálogo: sim) */
    public static function permissaoLiberada(string $permissao): bool
    {
        $origem = static::permissoes()[$permissao] ?? null;

        return $origem === null || static::habilitado("{$origem['modulo']}.{$origem['recurso']}");
    }

    /**
     * Perfis padrão de todos os módulos, mesclados por nome (o primeiro módulo que define é o "dono").
     *
     * @return array<string, array{rotulo: string, descricao: ?string, modulo: string, permissoes: list<string>}>
     */
    public static function perfisPadrao(): array
    {
        $perfis = [];
        foreach (static::catalogo() as $modulo => $m) {
            foreach ($m['perfis'] ?? [] as $nome => $p) {
                $perfis[$nome] ??= ['rotulo' => $p['rotulo'] ?? $nome, 'descricao' => $p['descricao'] ?? null, 'modulo' => $modulo, 'permissoes' => []];
                $perfis[$nome]['permissoes'] = array_values(array_unique([...$perfis[$nome]['permissoes'], ...$p['permissoes'] ?? []]));
            }
        }

        return $perfis;
    }
}
