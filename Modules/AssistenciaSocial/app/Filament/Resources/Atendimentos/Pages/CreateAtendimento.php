<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;

class CreateAtendimento extends CreateRecord
{
    protected static string $resource = AtendimentoResource::class;

    protected static ?string $title = 'Registrar atendimento';

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
