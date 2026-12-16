<?php

namespace Modules\Educacao\Filament\Resources\Turmas\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Educacao\Filament\Resources\Turmas\TurmaResource;

class CreateTurma extends CreateRecord
{
    protected static string $resource = TurmaResource::class;
}
