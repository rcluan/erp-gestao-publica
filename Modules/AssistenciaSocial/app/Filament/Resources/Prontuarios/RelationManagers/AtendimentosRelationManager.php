<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;

/** Histórico de atendimentos da família (inclusive anteriores à abertura do prontuário). */
class AtendimentosRelationManager extends RelationManager
{
    protected static string $relationship = 'atendimentos';

    protected static ?string $title = 'Atendimentos';

    protected static ?string $modelLabel = 'atendimento';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return AtendimentoResource::table($table)->filters([])->toolbarActions([]);
    }
}
