<?php

namespace Modules\Educacao\Filament\Resources\Escolas\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Profissional;
use Modules\Educacao\Support\Censo;

/** Gestores da escola por ano letivo (declarados no Censo Escolar). */
class GestoresRelationManager extends RelationManager
{
    protected static string $relationship = 'gestores';

    protected static ?string $inverseRelationship = 'escola';

    protected static ?string $title = 'Gestão da escola';

    protected static ?string $modelLabel = 'gestor(a)';

    protected static ?string $pluralModelLabel = 'gestores';

    public function isReadOnly(): bool
    {
        return ! auth()->user()->can('edu.cadastros.gerenciar');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('ano_letivo_id')->label('Ano letivo')->required()
                ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id),
            Select::make('profissional_id')->label('Profissional')->required()->searchable()
                ->options(fn () => Profissional::with('pessoa')->where('ativo', true)->get()
                    ->sortBy(fn (Profissional $p) => mb_strtolower($p->nome()))->mapWithKeys(fn (Profissional $p) => [$p->id => $p->nome()])),
            Select::make('cargo')->options(Censo::CARGOS_GESTOR)->default('diretor')->required(),
            Select::make('situacao_funcional')->label('Vínculo / situação funcional')->options(Censo::SITUACOES_FUNCIONAIS),
            Select::make('criterio_acesso')->label('Critério de acesso ao cargo')->options(Censo::CRITERIOS_ACESSO_GESTOR)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['profissional.pessoa', 'anoLetivo']))
            ->columns([
                TextColumn::make('anoLetivo.ano')->label('Ano'),
                TextColumn::make('profissional.pessoa.nome')->label('Profissional')->formatStateUsing(fn ($state, $record) => $record->profissional->nome()),
                TextColumn::make('cargo')->formatStateUsing(fn ($state) => Censo::CARGOS_GESTOR[$state] ?? $state),
                TextColumn::make('criterio_acesso')->label('Acesso ao cargo')->formatStateUsing(fn ($state) => Censo::CRITERIOS_ACESSO_GESTOR[$state] ?? $state)->placeholder('—')->wrap(),
            ])
            ->filters([SelectFilter::make('ano_letivo_id')->label('Ano letivo')->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))
                ->default(fn () => AnoLetivo::corrente()?->id)])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->canAny(['edu.cadastros.gerenciar', 'edu.relatorios.visualizar']) ?? false;
    }
}
