<?php

namespace Modules\Educacao\Filament\Resources\Generos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Generos\GeneroResource;

class ManageGeneros extends ManageRecords
{
    protected static string $resource = GeneroResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
