<?php

namespace Modules\Educacao\Providers;

use App\Support\Modulos\ModuloServiceProvider;
use Modules\Educacao\Filament\Resources\Rotas\RotaResource;
use Modules\Frota\Support\Finalidades;

/** Módulo Gestão Escolar — slug de licença: educacao. Depende do módulo Frota (transporte escolar). */
class EducacaoServiceProvider extends ModuloServiceProvider
{
    protected string $name = 'Educacao';

    protected string $nameLower = 'educacao';

    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Rotas escolares aparecem na visão geral da frota, mas são editadas aqui
        Finalidades::registrar('escolar', 'Transporte escolar', RotaResource::class);
    }
}
