<?php

namespace App\Filament\Concerns;

use App\Support\Modulos\Modulos;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Resource de módulo licenciável com autorização por permissão (sem policy por model).
 *
 *   protected static string $modulo = 'educacao';
 *   protected static string $permissaoGerenciar = 'edu.turmas.gerenciar';
 *   protected static ?string $permissaoVisualizar = 'edu.alunos.visualizar'; // opcional
 *
 * Sem licença → tudo negado. viewAny/view → visualizar OU gerenciar; demais ações → gerenciar.
 */
trait RecursoDeModulo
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

        $user = auth()->user();
        if (! $user) {
            return Response::deny();
        }

        if (in_array($action, ['forceDelete', 'forceDeleteAny'], true)) {
            return Response::deny('Exclusão definitiva não é permitida.');
        }

        $permissoes = in_array($action, ['viewAny', 'view'], true)
            ? array_filter([static::$permissaoVisualizar ?? null, static::$permissaoGerenciar])
            : [static::$permissaoGerenciar];

        return $user->canAny($permissoes) ? Response::allow() : Response::deny();
    }

    /** Converte erros de regra de negócio ("campo" → "data.campo") para aparecerem no formulário. */
    public static function errosNoFormulario(ValidationException $e, string $prefixo = 'data'): ValidationException
    {
        return ValidationException::withMessages(
            collect($e->errors())->mapWithKeys(fn ($msgs, $campo) => ["{$prefixo}.{$campo}" => $msgs])->all(),
        );
    }
}
