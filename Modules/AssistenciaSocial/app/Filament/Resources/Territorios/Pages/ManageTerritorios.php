<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Territorios\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\AssistenciaSocial\Filament\Resources\Territorios\TerritorioResource;

class ManageTerritorios extends ManageRecords
{
    protected static string $resource = TerritorioResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
