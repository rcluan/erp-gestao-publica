<?php

namespace Modules\Educacao\Filament\Resources\Escolas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\Escolas\EscolaResource;

class ListEscolas extends ListRecords
{
    protected static string $resource = EscolaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
