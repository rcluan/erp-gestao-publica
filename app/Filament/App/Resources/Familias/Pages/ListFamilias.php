<?php

namespace App\Filament\App\Resources\Familias\Pages;

use App\Filament\App\Resources\Familias\FamiliaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFamilias extends ListRecords
{
    protected static string $resource = FamiliaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
