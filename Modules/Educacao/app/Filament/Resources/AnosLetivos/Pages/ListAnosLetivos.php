<?php

namespace Modules\Educacao\Filament\Resources\AnosLetivos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Educacao\Filament\Resources\AnosLetivos\AnoLetivoResource;

class ListAnosLetivos extends ListRecords
{
    protected static string $resource = AnoLetivoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
