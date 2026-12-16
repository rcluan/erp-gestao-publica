<?php

namespace App\Providers;

use App\Models\Familia;
use App\Models\Perfil;
use App\Models\Pessoa;
use App\Models\User;
use App\Policies\AuditPolicy;
use App\Policies\CadastroUnicoPolicy;
use App\Policies\PerfilPolicy;
use App\Support\Modulos\Modulos;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use OwenIt\Auditing\Models\Audit;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Audit::class, AuditPolicy::class);
        Gate::policy(Perfil::class, PerfilPolicy::class);

        // Permissões (spatie) só valem se a funcionalidade a que pertencem estiver licenciada
        // para o órgão. Assim, desligar uma funcionalidade esconde telas, ações e relatórios
        // dela para todos os perfis, inclusive o administrador.
        Gate::before(function ($user, string $ability) {
            if (! method_exists($user, 'checkPermissionTo')) {
                return null;
            }
            if (! Modulos::permissaoLiberada($ability)) {
                return false;
            }

            return $user->checkPermissionTo($ability) ?: null;
        });
        Gate::policy(Pessoa::class, CadastroUnicoPolicy::class);
        Gate::policy(Familia::class, CadastroUnicoPolicy::class);

        // Registra o último acesso dos servidores do órgão (sem gerar auditoria).
        Event::listen(Login::class, function (Login $event) {
            if (tenancy()->initialized && $event->user instanceof User) {
                $event->user->forceFill(['ultimo_acesso_em' => now()])->saveQuietly();
            }
        });
    }
}
