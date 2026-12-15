<?php

namespace Modules\AssistenciaSocial\Providers;

use App\Support\Modulos\ModuloServiceProvider;

/** Módulo Gestão Socioassistencial (SUAS) — slug de licença: assistencia-social. */
class AssistenciaSocialServiceProvider extends ModuloServiceProvider
{
    protected string $name = 'AssistenciaSocial';

    protected string $nameLower = 'assistenciasocial';

    protected array $providers = [
        EventServiceProvider::class,
    ];
}
