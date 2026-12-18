<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\AcompanhamentoResource;

class ListAcompanhamentos extends ListRecords
{
    protected static string $resource = AcompanhamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Iniciar acompanhamento')];
    }
}
