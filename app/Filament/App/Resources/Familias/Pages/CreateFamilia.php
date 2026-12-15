<?php

namespace App\Filament\App\Resources\Familias\Pages;

use App\Filament\App\Resources\Familias\FamiliaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFamilia extends CreateRecord
{
    protected static string $resource = FamiliaResource::class;

    /** Após criar, vai para a edição para incluir os membros. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
