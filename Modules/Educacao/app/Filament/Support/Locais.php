<?php

namespace Modules\Educacao\Filament\Support;

use Modules\Educacao\Models\Escola;

/** Locais de estoque visíveis ao usuário ("central" = almoxarifado da Secretaria). */
final class Locais
{
    public const CENTRAL = 'central';

    public static function opcoes(bool $incluirCentral = true): array
    {
        $escolas = Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id')->all();

        return $incluirCentral && self::podeCentral() ? [self::CENTRAL => 'Almoxarifado central', ...$escolas] : $escolas;
    }

    public static function podeCentral(): bool
    {
        return auth()->user()?->can('edu.alimentacao.gerenciar') ?? false;
    }

    public static function escolaId(int|string|null $local): ?int
    {
        return $local === null || $local === '' || $local === self::CENTRAL ? null : (int) $local;
    }

    /** Garante que o local escolhido é visível ao usuário. */
    public static function validar(int|string|null $local): ?int
    {
        abort_unless($local !== null && array_key_exists((string) $local, self::opcoes()), 403);

        return self::escolaId($local);
    }
}
