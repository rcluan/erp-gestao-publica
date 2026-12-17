<?php

namespace Modules\Frota\Filament\Resources\Rotas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Frota\Filament\Resources\Rotas\RotaResource;

class ListRotas extends ListRecords
{
    protected static string $resource = RotaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
