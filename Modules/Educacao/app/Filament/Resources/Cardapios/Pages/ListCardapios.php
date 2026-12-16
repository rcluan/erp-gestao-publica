<?php

namespace Modules\Educacao\Filament\Resources\Cardapios\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\Cardapios\CardapioResource;

class ListCardapios extends ListRecords
{
    protected static string $resource = CardapioResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
