<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Violacoes\ViolacaoResource;

class ViolacoesRelationManager extends RelationManager
{
    protected static string $relationship = 'violacoes';

    protected static ?string $title = 'Violações de direitos';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return ViolacaoResource::table($table)->filters([])->toolbarActions([]);
    }
}
