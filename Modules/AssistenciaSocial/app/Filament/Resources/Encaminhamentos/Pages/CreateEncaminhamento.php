<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\EncaminhamentoResource;

class CreateEncaminhamento extends CreateRecord
{
    protected static string $resource = EncaminhamentoResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
