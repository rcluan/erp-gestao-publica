<?php

namespace App\Filament\Concerns;

use App\Support\Modulos\Modulos;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Para Resources de um módulo licenciável. Declare na classe:
 *     protected static string $modulo = 'assistencia-social';
 *
 * Todas as checagens do Filament (menu, listar, criar, editar, excluir...) passam
 * por getAuthorizationResponse(); sem licença ativa, tudo é negado (403).
 */
trait PertenceAModulo
{
    public static function getModulo(): string
    {
        return static::$modulo;
    }

    public static function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        if (! Modulos::habilitado(static::$modulo)) {
            return Response::deny('Módulo não contratado por este órgão.');
        }

        return parent::getAuthorizationResponse($action, $record);
    }
}
