<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\EncaminhamentoResource;

class ListEncaminhamentos extends ListRecords
{
    protected static string $resource = EncaminhamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo encaminhamento')];
    }
}
