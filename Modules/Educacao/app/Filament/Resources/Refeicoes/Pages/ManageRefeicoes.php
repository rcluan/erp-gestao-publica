<?php

namespace Modules\Educacao\Filament\Resources\Refeicoes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Refeicoes\RefeicaoResource;

class ManageRefeicoes extends ManageRecords
{
    protected static string $resource = RefeicaoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
