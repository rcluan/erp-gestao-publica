<?php

namespace App\Policies;

use App\Models\User;
use OwenIt\Auditing\Models\Audit;

/** Trilha de auditoria é somente leitura (LGPD / controle interno). */
class AuditPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('auditoria.visualizar');
    }

    public function view(User $user, Audit $audit): bool
    {
        return $user->can('auditoria.visualizar');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Audit $audit): bool
    {
        return false;
    }

    public function delete(User $user, Audit $audit): bool
    {
        return false;
    }
}
