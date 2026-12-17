<?php

namespace App\Filament\Concerns;

/** Filament capitaliza cada palavra do rótulo ("Rotas Escolares"); em português só a primeira. */
trait RotuloEmPortugues
{
    public static function getTitleCaseModelLabel(): string
    {
        return ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return ucfirst(static::getPluralModelLabel());
    }
}
