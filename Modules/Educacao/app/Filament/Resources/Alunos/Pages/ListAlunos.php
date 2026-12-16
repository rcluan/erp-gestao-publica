<?php

namespace Modules\Educacao\Filament\Resources\Alunos\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;

class ListAlunos extends ListRecords
{
    protected static string $resource = AlunoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Busca unificada (nome, CPF, NIS, INEP, código de matrícula). */
    protected function applySearchToTableQuery(Builder $query): Builder
    {
        $termo = $this->getTableSearch();

        return filled($termo) ? AlunoResource::aplicarBusca($query, $termo) : $query;
    }
}
