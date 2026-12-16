<?php

namespace Modules\Educacao\Filament\Resources\Componentes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Componentes\ComponenteResource;

class ManageComponentes extends ManageRecords
{
    protected static string $resource = ComponenteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
