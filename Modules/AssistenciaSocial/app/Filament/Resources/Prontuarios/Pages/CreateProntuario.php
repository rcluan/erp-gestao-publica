<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;

class CreateProntuario extends CreateRecord
{
    protected static string $resource = ProntuarioResource::class;

    protected static ?string $title = 'Abrir prontuário SUAS';

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
