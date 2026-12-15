<?php

namespace App\Filament\App\Resources\Familias\RelationManagers;

use App\Filament\App\Resources\Pessoas\PessoaResource;
use App\Models\Familia;
use App\Models\Pessoa;
use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\DissociateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Composição familiar: vincular pessoas do cadastro único e definir o responsável. */
class MembrosRelationManager extends RelationManager
{
    protected static string $relationship = 'membros';

    /** O inflector (inglês) adivinharia "familium". */
    protected static ?string $inverseRelationship = 'familia';

    protected static ?string $title = 'Composição familiar';

    protected static ?string $modelLabel = 'membro';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome')->formatStateUsing(fn (Pessoa $r) => $r->nomeExibicao()),
                TextColumn::make('parentesco')->formatStateUsing(fn ($state) => Pessoa::PARENTESCOS[$state] ?? '—'),
                TextColumn::make('data_nascimento')->label('Idade')
                    ->formatStateUsing(fn (Pessoa $r) => $r->idade() !== null ? $r->idade().' anos' : '—'),
                TextColumn::make('cpf')->label('CPF'),
                TextColumn::make('nis')->label('NIS'),
                IconColumn::make('possui_deficiencia')->label('PcD')->boolean(),
            ])
            ->headerActions([
                AssociateAction::make()->label('Vincular pessoa')
                    ->recordSelectSearchColumns(['nome', 'nome_social', 'cpf', 'nis'])
                    ->recordSelectOptionsQuery(fn ($query) => $query->whereNull('familia_id'))
                    ->schema(fn (AssociateAction $action) => [
                        $action->getRecordSelect(),
                        Select::make('parentesco')->label('Relação com o responsável')
                            ->options(Pessoa::PARENTESCOS)->required(),
                    ])
                    ->after(function (array $data, Pessoa $record) {
                        /** @var Familia $familia */
                        $familia = $this->getOwnerRecord();
                        $data['parentesco'] === 'responsavel'
                            ? $familia->definirResponsavel($record)
                            : $record->update(['parentesco' => $data['parentesco']]);
                    }),
                Action::make('novaPessoa')->label('Cadastrar nova pessoa')->color('gray')
                    ->url(fn () => PessoaResource::getUrl('create')),
            ])
            ->recordActions([
                Action::make('definirResponsavel')->label('Tornar responsável')->icon(Heroicon::OutlinedStar)
                    ->visible(fn (Pessoa $r) => $r->parentesco !== 'responsavel')
                    ->requiresConfirmation()
                    ->action(function (Pessoa $record) {
                        /** @var Familia $familia */
                        $familia = $this->getOwnerRecord();
                        $familia->definirResponsavel($record);
                    }),
                DissociateAction::make()->label('Desvincular')
                    ->after(function (Pessoa $record) {
                        $record->update(['parentesco' => null]);
                        $familia = $this->getOwnerRecord();
                        if ($familia->responsavel_id === $record->id) {
                            $familia->update(['responsavel_id' => null]);
                        }
                    }),
            ]);
    }
}
