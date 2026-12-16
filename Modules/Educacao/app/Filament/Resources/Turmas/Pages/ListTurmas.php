<?php

namespace Modules\Educacao\Filament\Resources\Turmas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\Turmas\TurmaResource;

class ListTurmas extends ListRecords
{
    protected static string $resource = TurmaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
