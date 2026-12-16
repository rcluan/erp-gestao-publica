<?php

namespace App\Filament\App\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['unidade', 'roles']))
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable()->description(fn ($record) => $record->email),
                TextColumn::make('cpf')->label('CPF')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('unidade.nome')->label('Lotação'),
                TextColumn::make('roles.rotulo')->label('Perfis')->badge(),
                IconColumn::make('ativo')->boolean(),
                TextColumn::make('ultimo_acesso_em')->label('Último acesso')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Perfil')->relationship('roles', 'rotulo'),
                SelectFilter::make('unidade_id')->label('Lotação')->relationship('unidade', 'nome'),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('name');
    }
}
