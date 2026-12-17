<?php

namespace Modules\Frota\Providers;

use App\Support\Modulos\ModuloServiceProvider;

/**
 * Módulo Gestão de Frota — slug de licença: frota.
 *
 * Os cadastros (veículos e condutores) também são liberados por funcionalidades de
 * outros módulos que os "incluem" (ex.: educacao.transporte), ver config/modulos.php.
 */
class FrotaServiceProvider extends ModuloServiceProvider
{
    protected string $name = 'Frota';

    protected string $nameLower = 'frota';
}
