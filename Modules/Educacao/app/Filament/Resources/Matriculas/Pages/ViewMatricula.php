<?php

namespace Modules\Educacao\Filament\Resources\Matriculas\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\Educacao\Filament\Resources\Matriculas\MatriculaResource;
use Modules\Educacao\Filament\Support\DocumentosAcoes;
use Modules\Educacao\Filament\Support\MatriculaCampos;

class ViewMatricula extends ViewRecord
{
    protected static string $resource = MatriculaResource::class;

    protected function getHeaderActions(): array
    {
        return [DocumentosAcoes::matricula(), ...MatriculaCampos::acoes()];
    }
}
