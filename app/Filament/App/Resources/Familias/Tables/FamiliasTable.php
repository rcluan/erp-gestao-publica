<?php

namespace App\Filament\App\Resources\Familias\Tables;

use App\Models\Familia;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class FamiliasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['responsavel', 'endereco'])->withCount('membros'))
            ->columns([
                TextColumn::make('id')->label('Nº')->sortable()->formatStateUsing(fn ($state) => "#{$state}"),
                TextColumn::make('responsavel.nome')->label('Responsável familiar')->searchable()->placeholder('Não definido'),
                TextColumn::make('codigo_familiar')->label('Cód. CadÚnico')->searchable(),
                TextColumn::make('membros_count')->label('Membros')->badge()->color('gray'),
                TextColumn::make('renda_familiar_total')->label('Renda total')->money('BRL')->toggleable(),
                TextColumn::make('endereco.bairro')->label('Bairro'),
                TextColumn::make('cadunico_atualizado_em')->label('Atualização CadÚnico')->date('d/m/Y')
                    ->color(fn (Familia $r) => $r->cadunico_atualizado_em?->lt(now()->subYears(2)) ? 'danger' : null)
                    ->toggleable(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make()])
            ->defaultSort('id', 'desc');
    }
}
