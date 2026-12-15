<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Política do cadastro único (Pessoa e Família). */
class CadastroUnicoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pessoas.visualizar');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can('pessoas.visualizar');
    }

    public function create(User $user): bool
    {
        return $user->can('pessoas.gerenciar');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('pessoas.gerenciar');
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can('pessoas.gerenciar');
    }

    public function restore(User $user, Model $model): bool
    {
        return $user->can('pessoas.gerenciar');
    }

    /** Exclusão definitiva nunca pela interface (histórico e LGPD: anonimização é processo próprio). */
    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }

    public function associate(User $user, Model $model): bool
    {
        return $user->can('pessoas.gerenciar');
    }

    public function dissociate(User $user, Model $model): bool
    {
        return $user->can('pessoas.gerenciar');
    }
}
