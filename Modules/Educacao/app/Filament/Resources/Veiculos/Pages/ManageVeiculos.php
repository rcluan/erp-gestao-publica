<?php

namespace Modules\Educacao\Filament\Resources\Veiculos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Veiculos\VeiculoResource;

class ManageVeiculos extends ManageRecords
{
    protected static string $resource = VeiculoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
