<?php

namespace App\Policies;

use App\Models\Unidade;
use App\Models\User;

class UnidadePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('unidades.gerenciar');
    }

    public function view(User $user, Unidade $unidade): bool
    {
        return $user->can('unidades.gerenciar');
    }

    public function create(User $user): bool
    {
        return $user->can('unidades.gerenciar');
    }

    public function update(User $user, Unidade $unidade): bool
    {
        return $user->can('unidades.gerenciar');
    }

    public function delete(User $user, Unidade $unidade): bool
    {
        return $user->can('unidades.gerenciar');
    }
}
