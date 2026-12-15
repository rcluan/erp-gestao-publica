<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function create(User $user): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    /** Usuários não são excluídos (trilha de auditoria): são inativados. */
    public function delete(User $user, User $model): bool
    {
        return false;
    }
}
