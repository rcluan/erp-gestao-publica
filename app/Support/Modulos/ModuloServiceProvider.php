<?php

namespace App\Support\Modulos;

use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/**
 * Base dos providers de módulo. Diferença para o nwidart: NÃO registra as
 * migrations do módulo no schema central — elas rodam nos schemas dos órgãos
 * (ver config/tenancy.php → migration_parameters). Rotas em routes/tenant.php
 * são registradas no domínio do órgão.
 */
abstract class ModuloServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registrarRotasDoOrgao();
    }

    /** Modules/<Pacote>/routes/tenant.php → rotas no domínio do órgão (tenancy inicializada). */
    protected function registrarRotasDoOrgao(): void
    {
        $arquivo = base_path("Modules/{$this->name}/routes/tenant.php");

        if (is_file($arquivo) && ! $this->app->routesAreCached()) {
            Route::middleware(['web', InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class])->group($arquivo);
        }
    }
}
