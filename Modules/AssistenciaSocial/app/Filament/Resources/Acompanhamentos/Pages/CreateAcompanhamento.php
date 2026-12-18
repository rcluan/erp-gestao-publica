<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\AcompanhamentoResource;

class CreateAcompanhamento extends CreateRecord
{
    protected static string $resource = AcompanhamentoResource::class;

    protected static ?string $title = 'Iniciar acompanhamento familiar';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (ValidationException $e) {
            throw AcompanhamentoResource::errosNoFormulario($e);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
