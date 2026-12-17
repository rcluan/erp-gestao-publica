<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\EncaminhamentoResource;

class EncaminhamentosRelationManager extends RelationManager
{
    protected static string $relationship = 'encaminhamentos';

    protected static ?string $title = 'Encaminhamentos';

    protected static ?string $modelLabel = 'encaminhamento';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return EncaminhamentoResource::table($table)->filters([])->toolbarActions([]);
    }
}
