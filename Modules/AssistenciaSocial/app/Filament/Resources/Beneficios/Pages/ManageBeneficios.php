<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Beneficios\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\BeneficioResource;
use Modules\AssistenciaSocial\Models\Beneficio;

class ManageBeneficios extends ManageRecords
{
    protected static string $resource = BeneficioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrar solicitação')->modalHeading('Registrar solicitação de benefício eventual')->modalWidth('4xl')->modalSubmitActionLabel('Registrar')->createAnother(false)
                ->using(function (array $data) {
                    try {
                        return Beneficio::create($data);
                    } catch (ValidationException $e) {
                        throw BeneficioResource::errosNoFormulario($e, 'mountedActions.0.data');
                    }
                }),
        ];
    }
}
