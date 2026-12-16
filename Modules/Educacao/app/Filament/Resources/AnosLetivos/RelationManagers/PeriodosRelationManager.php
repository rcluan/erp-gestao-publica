<?php

namespace Modules\Educacao\Filament\Resources\AnosLetivos\RelationManagers;

use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PeriodosRelationManager extends RelationManager
{
    protected static string $relationship = 'periodos';

    protected static ?string $inverseRelationship = 'anoLetivo';

    protected static ?string $title = 'Períodos de avaliação';

    protected static ?string $modelLabel = 'período';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('nome')->required(),
            DatePicker::make('inicio')->label('Início')->required(),
            DatePicker::make('fim')->required()->after('inicio'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('numero')->label('Nº'),
                TextColumn::make('nome'),
                TextColumn::make('inicio')->label('Início')->date('d/m/Y'),
                TextColumn::make('fim')->date('d/m/Y'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('numero')
            ->paginated(false);
    }
}
