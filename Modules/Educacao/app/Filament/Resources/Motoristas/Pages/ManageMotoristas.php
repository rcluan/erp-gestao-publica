<?php

namespace Modules\Educacao\Filament\Resources\Motoristas\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Educacao\Filament\Resources\Motoristas\MotoristaResource;

class ManageMotoristas extends ManageRecords
{
    protected static string $resource = MotoristaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
