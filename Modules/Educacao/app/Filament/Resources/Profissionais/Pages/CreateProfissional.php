<?php

namespace Modules\Educacao\Filament\Resources\Profissionais\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Educacao\Filament\Resources\Profissionais\ProfissionalResource;

class CreateProfissional extends CreateRecord
{
    protected static string $resource = ProfissionalResource::class;
}
