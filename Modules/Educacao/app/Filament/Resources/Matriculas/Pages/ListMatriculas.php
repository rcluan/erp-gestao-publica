<?php

namespace Modules\Educacao\Filament\Resources\Matriculas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;

class ListMatriculas extends ListRecords
{
    protected static string $resource = MatriculaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
