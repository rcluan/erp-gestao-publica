<?php

namespace Modules\Educacao\Filament\Resources\Alunos\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;
use Modules\Educacao\Filament\Support\DocumentosAcoes;

class ViewAluno extends ViewRecord
{
    protected static string $resource = AlunoResource::class;

    protected function getHeaderActions(): array
    {
        return [DocumentosAcoes::fichaAluno(), EditAction::make()];
    }
}
