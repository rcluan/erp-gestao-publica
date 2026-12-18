<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages;

use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;

class EditGrupoScfv extends EditRecord
{
    protected static string $resource = GrupoScfvResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }
}
