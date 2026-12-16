<?php

namespace Modules\Educacao\Filament\Resources\Alunos\Pages;

use Filament\Resources\Pages\EditRecord;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;

class EditAluno extends EditRecord
{
    protected static string $resource = AlunoResource::class;
}
