<?php

namespace App\Support\Modulos;

use App\Models\Tenant;

/** Consulta ao catálogo de módulos e à licença do órgão atual. */
class Modulos
{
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

    /** O órgão atual (tenancy inicializada) pode usar o módulo? */
    public static function habilitado(string $slug): bool
    {
        if (static::catalogo()[$slug]['core'] ?? false) {
            return true;
        }

        $tenant = tenant();

        return $tenant instanceof Tenant && $tenant->ativo && $tenant->temModulo($slug);
    }
}
