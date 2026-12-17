<?php

namespace Modules\Frota\Filament\Resources\Viagens\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Filament\Resources\Viagens\ViagemResource;

class CreateViagem extends CreateRecord
{
    protected static string $resource = ViagemResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(AgendaFrota::class)->salvar($data);
        } catch (ValidationException $e) {
            throw ViagemResource::errosNoFormulario($e);
        }
    }
}
