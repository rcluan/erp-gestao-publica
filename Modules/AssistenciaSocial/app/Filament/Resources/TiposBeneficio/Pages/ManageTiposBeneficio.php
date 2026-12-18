<?php

namespace Modules\AssistenciaSocial\Filament\Resources\TiposBeneficio\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\AssistenciaSocial\Filament\Resources\TiposBeneficio\TipoBeneficioResource;

class ManageTiposBeneficio extends ManageRecords
{
    protected static string $resource = TipoBeneficioResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo tipo de benefício')->modalHeading('Novo tipo de benefício eventual')->modalWidth('3xl')->createAnother(false)];
    }
}
