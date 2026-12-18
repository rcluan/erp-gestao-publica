<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;

class CreateGrupoScfv extends CreateRecord
{
    protected static string $resource = GrupoScfvResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
