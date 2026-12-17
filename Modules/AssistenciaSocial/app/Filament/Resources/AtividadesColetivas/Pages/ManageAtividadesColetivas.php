<?php

namespace Modules\AssistenciaSocial\Filament\Resources\AtividadesColetivas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\AssistenciaSocial\Filament\Resources\AtividadesColetivas\AtividadeColetivaResource;

class ManageAtividadesColetivas extends ManageRecords
{
    protected static string $resource = AtividadeColetivaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Registrar atividade')];
    }
}
