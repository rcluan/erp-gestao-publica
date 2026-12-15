<?php

namespace App\Support\Modulos;

use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Base dos providers de módulo. Diferença para o nwidart: NÃO registra as
 * migrations do módulo no schema central — elas rodam nos schemas dos órgãos
 * (ver config/tenancy.php → migration_parameters).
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
    }
}
