<?php

namespace Modules\Educacao\Filament\Resources\Turmas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Educacao\Filament\Resources\Turmas\Pages\CreateTurma;
use Modules\Educacao\Filament\Resources\Turmas\Pages\EditTurma;
use Modules\Educacao\Filament\Resources\Turmas\Pages\ListTurmas;
use Modules\Educacao\Filament\Resources\Turmas\RelationManagers\AlunosRelationManager;
use Modules\Educacao\Filament\Resources\Turmas\RelationManagers\ProfessoresRelationManager;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Censo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class TurmaResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.turmas.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alunos.visualizar';

    protected static ?string $model = Turma::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                Select::make('escola_id')->label('Escola')->required()->searchable()->columnSpan(2)
                    ->options(fn () => Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
                Select::make('ano_letivo_id')->label('Ano letivo')->required()
                    ->options(fn () => AnoLetivo::where('situacao', '!=', 'encerrado')->orderByDesc('ano')->pluck('ano', 'id'))
                    ->default(fn () => AnoLetivo::corrente()?->id),
                Select::make('serie_id')->label('Série / etapa')->required()
                    ->options(fn () => Serie::where('ativo', true)->orderBy('ordem')->pluck('nome', 'id')),
                TextInput::make('nome')->required()->maxLength(40)->placeholder('Ex.: 1º ano A'),
                Select::make('turno')->options(Edu::TURNOS)->required(),
                TextInput::make('vagas')->numeric()->minValue(1)->default(30)->required(),
                TextInput::make('sala')->maxLength(30),
                TextInput::make('codigo_inep')->label('Código INEP da turma')->maxLength(12),
                Toggle::make('ativo')->default(true)->inline(false),
            ]),
            Section::make('Censo Escolar')->columns(4)->columnSpanFull()->collapsible()->schema([
                Select::make('tipo_atendimento')->label('Tipo de atendimento')->options(Censo::TIPOS_ATENDIMENTO)->default('escolarizacao')->required(),
                Select::make('mediacao')->label('Mediação didático-pedagógica')->options(Censo::MEDIACOES)->default('presencial')->required(),
                TextInput::make('horario_inicio')->label('Horário de início')->type('time'),
                TextInput::make('horario_fim')->label('Horário de término')->type('time'),
                CheckboxList::make('dias_semana')->label('Dias de funcionamento')->options(Edu::DIAS_SEMANA + [6 => 'Sábado', 7 => 'Domingo'])
                    ->columns(7)->columnSpan(3)->default([1, 2, 3, 4, 5]),
                Select::make('etapa_censo')->label('Etapa no Censo')->options(Censo::ETAPAS)
                    ->placeholder('A mesma da série')->helperText('Preencha só se for diferente da série (ex.: turma multietapa).'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['escola', 'serie', 'anoLetivo'])->withCount('matriculasAtivas'))
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('escola.nome')->label('Escola')->searchable()->sortable(),
                TextColumn::make('serie.nome')->label('Série'),
                TextColumn::make('turno')->formatStateUsing(fn ($state) => Edu::TURNOS[$state] ?? $state),
                TextColumn::make('anoLetivo.ano')->label('Ano')->sortable(),
                TextColumn::make('matriculas_ativas_count')->label('Ocupação')
                    ->formatStateUsing(fn ($state, Turma $r) => "{$state}/{$r->vagas}")->badge()
                    ->color(fn ($state, Turma $r) => $state >= $r->vagas ? 'danger' : ($state >= $r->vagas * 0.9 ? 'warning' : 'success')),
            ])
            ->filters([
                SelectFilter::make('ano_letivo_id')->label('Ano letivo')
                    ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id),
                SelectFilter::make('escola_id')->label('Escola')
                    ->options(fn () => Escola::visiveisPara(auth()->user())->orderBy('nome')->pluck('nome', 'id'))->searchable(),
                SelectFilter::make('serie_id')->label('Série')->options(fn () => Serie::orderBy('ordem')->pluck('nome', 'id')),
                SelectFilter::make('turno')->options(Edu::TURNOS),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome');
    }

    public static function getRelations(): array
    {
        return [AlunosRelationManager::class, ProfessoresRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTurmas::route('/'),
            'create' => CreateTurma::route('/create'),
            'edit' => EditTurma::route('/{record}/edit'),
        ];
    }
}
