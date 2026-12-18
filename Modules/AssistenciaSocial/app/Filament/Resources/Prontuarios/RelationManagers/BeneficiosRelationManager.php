<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers;

use App\Support\Modulos\Modulos;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\BeneficioResource;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Support\Beneficios;

/** Benefícios eventuais pedidos por membros da família (a concessão é feita em Benefícios eventuais). */
class BeneficiosRelationManager extends RelationManager
{
    protected static string $relationship = 'beneficios';

    protected static ?string $title = 'Benefícios eventuais';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Modulos::habilitado('assistencia-social.beneficios')
            && (auth()->user()?->canAny(BeneficioResource::PERMISSOES) ?? false)
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'tipo']))
            ->columns([
                TextColumn::make('numero')->label('Nº')->state(fn (Beneficio $record) => $record->numero()),
                TextColumn::make('pessoa.nome')->label('Requerente')
                    ->formatStateUsing(fn ($state, Beneficio $record) => $record->pessoa->nomeExibicao()),
                TextColumn::make('tipo.nome')->label('Benefício')->description(fn (Beneficio $record) => $record->descricaoDoQueSeraConcedido()),
                TextColumn::make('solicitado_em')->label('Solicitado')->date('d/m/Y'),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Beneficios::SITUACOES[$state] ?? $state)->color(fn ($state) => Beneficios::CORES[$state] ?? 'gray')
                    ->description(fn (Beneficio $record) => $record->entregue_em ? 'Entregue em '.$record->entregue_em->format('d/m/Y') : null),
            ])
            ->defaultSort('solicitado_em', 'desc');
    }
}
