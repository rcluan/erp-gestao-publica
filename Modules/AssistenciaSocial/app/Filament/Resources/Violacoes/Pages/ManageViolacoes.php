<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Violacoes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\AssistenciaSocial\Filament\Resources\Violacoes\ViolacaoResource;

class ManageViolacoes extends ManageRecords
{
    protected static string $resource = ViolacaoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Registrar violação')->modalWidth('4xl')];
    }
}
