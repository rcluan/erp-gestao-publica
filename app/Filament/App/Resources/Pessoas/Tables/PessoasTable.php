<?php

namespace App\Filament\App\Resources\Pessoas\Tables;

use App\Models\Pessoa;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PessoasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['familia', 'endereco']))
            ->columns([
                TextColumn::make('nome')->searchable(['nome', 'nome_social'])->sortable()
                    ->formatStateUsing(fn (Pessoa $r) => $r->nomeExibicao())
                    ->description(fn (Pessoa $r) => $r->nome_social ? "Nome civil: {$r->nome}" : null),
                TextColumn::make('cpf')->label('CPF')->searchable(),
                TextColumn::make('nis')->label('NIS')->searchable()->toggleable(),
                TextColumn::make('data_nascimento')->label('Nascimento')->date('d/m/Y')->sortable()
                    ->description(fn (Pessoa $r) => $r->idade() !== null ? $r->idade().' anos' : null),
                TextColumn::make('familia_id')->label('Família')->formatStateUsing(fn ($state) => "#{$state}")
                    ->description(fn (Pessoa $r) => Pessoa::PARENTESCOS[$r->parentesco] ?? null),
                TextColumn::make('endereco.bairro')->label('Bairro')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('sexo')->options(Pessoa::SEXOS),
                TernaryFilter::make('possui_deficiencia')->label('Pessoa com deficiência'),
                TernaryFilter::make('familia_id')->label('Vinculada a família')->nullable(),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()])
            ->defaultSort('nome');
    }
}
