<?php

namespace Modules\Frota\Filament\Resources\Viagens\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Frota\Filament\Resources\Viagens\ViagemResource;

class ListViagens extends ListRecords
{
    protected static string $resource = ViagemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agendar viagem')];
    }
}
