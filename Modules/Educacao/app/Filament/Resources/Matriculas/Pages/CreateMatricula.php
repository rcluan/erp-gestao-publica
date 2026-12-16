<?php

namespace Modules\Educacao\Filament\Resources\Matriculas\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;

class CreateMatricula extends CreateRecord
{
    protected static string $resource = MatriculaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(GestaoMatricula::class)->matricular($data);
        } catch (ValidationException $e) {
            throw MatriculaResource::errosNoFormulario($e);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
