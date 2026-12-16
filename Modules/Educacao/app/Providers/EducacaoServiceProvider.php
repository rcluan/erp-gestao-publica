<?php

namespace Modules\Educacao\Providers;

use App\Support\Modulos\ModuloServiceProvider;

/** Módulo Gestão Escolar — slug de licença: educacao. */
class EducacaoServiceProvider extends ModuloServiceProvider
{
    protected string $name = 'Educacao';

    protected string $nameLower = 'educacao';

    protected array $providers = [
        EventServiceProvider::class,
    ];
}
