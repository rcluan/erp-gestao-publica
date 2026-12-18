<?php

namespace Modules\AssistenciaSocial\Filament\Resources\GruposScfv;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages\CreateGrupoScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages\EditGrupoScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages\ListGruposScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages\ViewGrupoScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers\EncontrosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers\InscricoesRelationManager;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Support\Scfv;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Grupos do SCFV: faixa etária, capacidade, orientador(a) social, participantes e encontros. */
class GrupoScfvResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social.scfv';

    protected static string $permissaoGerenciar = 'social.scfv.gerenciar';

    protected static ?string $permissaoVisualizar = 'social.scfv.frequencia';

    protected static ?string $model = GrupoScfv::class;

    protected static ?string $slug = 'social/scfv';

    protected static ?string $modelLabel = 'grupo do SCFV';

    protected static ?string $pluralModelLabel = 'grupos do SCFV';

    protected static ?string $navigationLabel = 'Grupos do SCFV';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 55;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** Pode registrar encontros e chamada neste grupo? */
    public static function podeRegistrarFrequencia(GrupoScfv $grupo): bool
    {
        return static::canView($grupo) && $grupo->ativo
            && (auth()->user()?->canAny(['social.scfv.frequencia', 'social.scfv.gerenciar']) ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        $usuarios = fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id');

        return $schema->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(150)->columnSpan(2)->placeholder('Ex.: Grupo Crescer — manhã'),
                Select::make('unidade_id')->label('CRAS de referência')->required()
                    ->options(fn () => Suas::unidades()->where('tipo', 'cras')->pluck('nome', 'id'))
                    ->default(fn () => Suas::unidadePadrao()),
                Select::make('faixa_etaria')->label('Faixa etária')->options(Scfv::opcoesFaixas())->required(),
                TextInput::make('capacidade')->label('Capacidade (vagas)')->numeric()->required()->minValue(1)->maxValue(500),
                Toggle::make('ativo')->default(true)->inline(false),
                TextInput::make('executor')->label('Executado por (OSC parceira)')->maxLength(150)->columnSpan(2)
                    ->placeholder('Deixe vazio quando a execução é direta, pelo próprio CRAS'),
                TextInput::make('local')->label('Local dos encontros')->maxLength(150),
                Select::make('orientador_id')->label('Orientador(a) social')->searchable()->options($usuarios)
                    ->helperText('Conduz os encontros e registra a frequência. Pode ser de uma OSC: basta ter usuário com o perfil de orientador(a) social.'),
                Select::make('tecnico_id')->label('Técnico(a) de referência do CRAS')->searchable()->options($usuarios),
                CheckboxList::make('dias_semana')->label('Dias dos encontros')->options(Scfv::DIAS_SEMANA)->columns(7)->columnSpan(3),
                TimePicker::make('horario_inicio')->label('Início')->seconds(false),
                TimePicker::make('horario_fim')->label('Término')->seconds(false)->after('horario_inicio'),
                Textarea::make('observacoes')->label('Observações (percurso, eixos, atividades)')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['unidade', 'orientador'])
                ->withCount(['ativas', 'ativas as prioritarios_count' => fn ($q) => $q->where('prioritario', true)]))
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()
                    ->description(fn (GrupoScfv $record) => $record->faixaRotulo()),
                TextColumn::make('unidade.nome')->label('CRAS')
                    ->description(fn (GrupoScfv $record) => $record->executor ?: 'Execução direta'),
                TextColumn::make('horario')->label('Encontros')->state(fn (GrupoScfv $record) => $record->horario())->placeholder('—')
                    ->description(fn (GrupoScfv $record) => $record->local),
                TextColumn::make('orientador.name')->label('Orientador(a)')->placeholder('Não definido')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ativas_count')->label('Ocupação')->badge()
                    ->formatStateUsing(fn ($state, GrupoScfv $record) => "{$state}/{$record->capacidade}")
                    ->color(fn ($state, GrupoScfv $record) => $state >= $record->capacidade ? 'warning' : 'success'),
                TextColumn::make('prioritarios_count')->label('Prioritário')
                    ->formatStateUsing(fn ($state, GrupoScfv $record) => $record->ativas_count ? round(100 * $state / $record->ativas_count).'%' : '—')
                    ->description(fn ($state) => "{$state} participante(s)"),
            ])
            ->filters([
                SelectFilter::make('unidade_id')->label('CRAS')->options(fn () => Suas::unidades()->where('tipo', 'cras')->pluck('nome', 'id')),
                SelectFilter::make('faixa_etaria')->label('Faixa etária')->options(Scfv::opcoesFaixas()),
                TernaryFilter::make('ativo')->default(true),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->defaultSort('nome');
    }

    public static function getRelations(): array
    {
        return [InscricoesRelationManager::class, EncontrosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGruposScfv::route('/'),
            'create' => CreateGrupoScfv::route('/create'),
            'view' => ViewGrupoScfv::route('/{record}'),
            'edit' => EditGrupoScfv::route('/{record}/edit'),
        ];
    }
}
