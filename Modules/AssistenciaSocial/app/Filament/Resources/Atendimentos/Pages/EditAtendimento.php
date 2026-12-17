<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;

class EditAtendimento extends EditRecord
{
    protected static string $resource = AtendimentoResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
