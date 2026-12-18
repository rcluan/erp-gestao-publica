<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;

class ListGruposScfv extends ListRecords
{
    protected static string $resource = GrupoScfvResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo grupo')];
    }
}
