<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;

class ListProntuarios extends ListRecords
{
    protected static string $resource = ProntuarioResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Abrir prontuário')];
    }
}
