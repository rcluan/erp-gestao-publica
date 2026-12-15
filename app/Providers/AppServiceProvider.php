<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\AuditPolicy;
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

        // Registra o último acesso dos servidores do órgão (sem gerar auditoria).
        Event::listen(Login::class, function (Login $event) {
            if (tenancy()->initialized && $event->user instanceof User) {
                $event->user->forceFill(['ultimo_acesso_em' => now()])->saveQuietly();
            }
        });
    }
}
