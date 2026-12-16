<?php

namespace Modules\Educacao\Filament\Resources\Escolas\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Educacao\Filament\Resources\Escolas\EscolaResource;

class CreateEscola extends CreateRecord
{
    protected static string $resource = EscolaResource::class;
}
