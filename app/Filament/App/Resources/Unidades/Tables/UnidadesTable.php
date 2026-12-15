<?php

namespace App\Filament\App\Resources\Unidades\Tables;

use App\Models\Unidade;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UnidadesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()->description(fn (Unidade $r) => $r->sigla),
                TextColumn::make('tipo')->badge()->formatStateUsing(fn ($state) => Unidade::TIPOS[$state] ?? $state),
                TextColumn::make('parent.nome')->label('Subordinada a')->toggleable(),
                TextColumn::make('usuarios_count')->counts('usuarios')->label('Usuários')->badge()->color('gray'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('tipo')->options(Unidade::TIPOS),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('nome');
    }
}
