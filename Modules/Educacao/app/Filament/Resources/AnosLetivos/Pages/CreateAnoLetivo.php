<?php

namespace Modules\Educacao\Filament\Resources\AnosLetivos\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Educacao\Filament\Resources\AnosLetivos\AnoLetivoResource;

class CreateAnoLetivo extends CreateRecord
{
    protected static string $resource = AnoLetivoResource::class;

    protected function afterCreate(): void
    {
        $this->getRecord()->gerarPeriodos();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
