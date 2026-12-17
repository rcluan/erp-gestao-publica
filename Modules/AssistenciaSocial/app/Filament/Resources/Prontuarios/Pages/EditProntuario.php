<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\ProntuarioResource;

class EditProntuario extends EditRecord
{
    protected static string $resource = ProntuarioResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
