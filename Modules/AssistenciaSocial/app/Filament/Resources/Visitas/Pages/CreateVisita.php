<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Visitas\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\VisitasDomiciliares;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\VisitaResource;

class CreateVisita extends CreateRecord
{
    protected static string $resource = VisitaResource::class;

    protected static ?string $title = 'Agendar visita domiciliar';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(VisitasDomiciliares::class)->agendar(
                Arr::only($data, ['unidade_id', 'familia_id', 'prevista_para', 'objetivo']),
                $data['tecnicos_ids'] ?? [],
                (bool) ($data['solicitar_veiculo'] ?? false),
                isset($data['horas_veiculo']) ? (int) $data['horas_veiculo'] : null,
            );
        } catch (ValidationException $e) {
            throw VisitaResource::errosNoFormulario($e);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
