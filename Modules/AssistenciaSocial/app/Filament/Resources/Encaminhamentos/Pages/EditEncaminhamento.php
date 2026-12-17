<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\EncaminhamentoResource;

class EditEncaminhamento extends EditRecord
{
    protected static string $resource = EncaminhamentoResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
