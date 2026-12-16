<?php

namespace App\Policies;

use App\Models\Perfil;
use App\Models\User;

class PerfilPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function view(User $user, Perfil $perfil): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function create(User $user): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    public function update(User $user, Perfil $perfil): bool
    {
        return $user->can('usuarios.gerenciar');
    }

    /** O administrador e perfis em uso não podem ser excluídos. */
    public function delete(User $user, Perfil $perfil): bool
    {
        return $user->can('usuarios.gerenciar') && ! $perfil->protegido() && ! $perfil->users()->exists();
    }
}
