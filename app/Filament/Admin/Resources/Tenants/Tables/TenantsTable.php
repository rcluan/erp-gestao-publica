<?php

namespace App\Filament\Admin\Resources\Tenants\Tables;

use App\Models\Tenant;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('domains')->withCount(['modulos' => fn ($q) => $q->where('ativo', true)]))
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()->description(fn (Tenant $r) => $r->id),
                TextColumn::make('tipo')->badge()->formatStateUsing(fn ($state) => Tenant::TIPOS[$state] ?? $state),
                TextColumn::make('uf')->label('UF')->sortable(),
                TextColumn::make('domains.domain')->label('Domínio')->listWithLineBreaks(),
                TextColumn::make('modulos_count')->label('Módulos')->badge()->color('gray'),
                IconColumn::make('ativo')->boolean(),
                TextColumn::make('created_at')->label('Criado em')->dateTime('d/m/Y H:i')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tipo')->options(Tenant::TIPOS),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome');
    }
}
