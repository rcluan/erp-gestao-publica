<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\MedidasSocioeducativas\MedidaSocioeducativaResource;

class MedidasRelationManager extends RelationManager
{
    protected static string $relationship = 'medidas';

    protected static ?string $title = 'Medidas socioeducativas';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return MedidaSocioeducativaResource::table($table)->filters([])->toolbarActions([]);
    }
}
