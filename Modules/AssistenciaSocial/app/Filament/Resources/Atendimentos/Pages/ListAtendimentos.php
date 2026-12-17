<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;

class ListAtendimentos extends ListRecords
{
    protected static string $resource = AtendimentoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Registrar atendimento')];
    }
}
