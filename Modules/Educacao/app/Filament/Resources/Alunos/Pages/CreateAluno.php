<?php

namespace Modules\Educacao\Filament\Resources\Alunos\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;

class CreateAluno extends CreateRecord
{
    protected static string $resource = AlunoResource::class;

    /** Depois de cadastrar o aluno, a ficha mostra o botão de matrícula. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
