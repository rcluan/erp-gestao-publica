<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\VisitaResource;

class VisitasRelationManager extends RelationManager
{
    protected static string $relationship = 'visitas';

    protected static ?string $title = 'Visitas domiciliares';

    protected static ?string $modelLabel = 'visita';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return VisitaResource::table($table)->filters([])->toolbarActions([]);
    }
}
