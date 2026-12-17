<?php

namespace Modules\Frota\Support;

/**
 * Finalidades de uso da frota (para que serve a rota/viagem).
 *
 * Módulos consumidores registram finalidades que eles mesmos gerenciam, com regras e
 * telas próprias (ex.: a Educação registra "escolar" com o RotaResource dela). Rotas dessas
 * finalidades aparecem na visão geral da frota, mas são editadas no módulo dono.
 */
class Finalidades
{
    public const BASE = [
        'administrativa' => 'Administrativa',
        'saude' => 'Saúde',
        'social' => 'Assistência social',
        'servicos' => 'Serviços urbanos e obras',
        'outra' => 'Outra',
    ];

    /** @var array<string, array{rotulo: string, resource: class-string}> */
    private static array $gerenciadas = [];

    /** @param  class-string  $resource  Resource Filament que edita rotas desta finalidade */
    public static function registrar(string $chave, string $rotulo, string $resource): void
    {
        static::$gerenciadas[$chave] = ['rotulo' => $rotulo, 'resource' => $resource];
    }

    /** @return array<string, string> todas: chave => rótulo */
    public static function todas(): array
    {
        return [...collect(static::$gerenciadas)->map(fn ($f) => $f['rotulo'])->all(), ...static::BASE];
    }

    /** Finalidades editáveis direto na frota (sem módulo dono). */
    public static function livres(): array
    {
        return array_diff_key(static::BASE, static::$gerenciadas);
    }

    public static function rotulo(?string $chave): string
    {
        return static::todas()[$chave] ?? (string) $chave;
    }

    /** @return class-string|null */
    public static function resourceDe(?string $chave): ?string
    {
        return static::$gerenciadas[$chave]['resource'] ?? null;
    }
}
