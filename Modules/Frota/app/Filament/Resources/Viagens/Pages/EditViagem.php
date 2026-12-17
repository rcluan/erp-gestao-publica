<?php

namespace Modules\Frota\Filament\Resources\Viagens\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Filament\Resources\Viagens\ViagemResource;

class EditViagem extends EditRecord
{
    protected static string $resource = ViagemResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(AgendaFrota::class)->salvar($data, $record);
        } catch (ValidationException $e) {
            throw ViagemResource::errosNoFormulario($e);
        }
    }
}
