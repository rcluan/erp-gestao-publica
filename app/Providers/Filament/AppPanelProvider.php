<?php

namespace App\Providers\Filament;

use App\Support\Modulos\Modulos;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/**
 * Painel do ÓRGÃO (domínio do tenant, ex.: ico.localhost/app).
 * Visual white-label (nome, cor, brasão) vem do tenant atual.
 * Recursos de cada módulo são descobertos em Modules/<Pacote>/app/Filament;
 * o acesso é barrado por licença via App\Filament\Concerns\PertenceAModulo.
 */
class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->id('app')
            ->path('app')
            ->default()
            ->login()
            ->passwordReset()
            ->profile()
            ->brandName(fn () => tenant()?->nomeExibicao() ?? config('app.name'))
            ->brandLogo(fn () => ($brasao = tenant('brasao_path')) ? Storage::disk('branding')->url($brasao) : null)
            ->colors(fn () => ['primary' => Color::hex(tenant('cor_primaria') ?: '#1d4ed8')])
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->pages([Dashboard::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([
                InitializeTenancyByDomain::class,
                PreventAccessFromCentralDomains::class,
            ], isPersistent: true)
            ->authMiddleware([Authenticate::class]);

        // Descoberta dos recursos de cada módulo implementado (licença checada em runtime).
        foreach (Modulos::catalogo() as $modulo) {
            $pacote = $modulo['pacote'] ?? null;
            $base = base_path("Modules/{$pacote}/app/Filament");

            if ($pacote && is_dir($base)) {
                foreach (['Resources' => 'discoverResources', 'Pages' => 'discoverPages', 'Widgets' => 'discoverWidgets'] as $dir => $metodo) {
                    if (is_dir("{$base}/{$dir}")) {
                        $panel->{$metodo}(in: "{$base}/{$dir}", for: "Modules\\{$pacote}\\Filament\\{$dir}");
                    }
                }
            }
        }

        return $panel;
    }
}
