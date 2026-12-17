<?php

namespace Modules\Educacao\Filament\Resources\Profissionais\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\Profissionais\ProfissionalResource;

class ListProfissionais extends ListRecords
{
    protected static string $resource = ProfissionalResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
