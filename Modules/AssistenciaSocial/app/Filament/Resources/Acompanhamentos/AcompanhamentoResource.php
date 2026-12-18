<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Unidade;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages\CreateAcompanhamento;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages\EditAcompanhamento;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages\ListAcompanhamentos;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\RelationManagers\EvolucaoRelationManager;
use Modules\AssistenciaSocial\Models\Acompanhamento;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Acompanhamento familiar PAIF/PAEFI: plano, ações pactuadas, evolução e desligamento. */
class AcompanhamentoResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.prontuario.gerenciar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Acompanhamento::class;

    protected static ?string $slug = 'social/acompanhamentos';

    protected static ?string $modelLabel = 'acompanhamento familiar';

    protected static ?string $pluralModelLabel = 'acompanhamentos familiares';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 15;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Plano de acompanhamento')->columns(3)->columnSpanFull()->schema([
                Select::make('prontuario_id')->label('Prontuário / família')->required()->searchable()->columnSpan(2)->disabledOn('edit')
                    ->getSearchResultsUsing(fn (string $search) => Prontuario::query()->with('familia.responsavel')
                        ->where('situacao', 'ativo')
                        ->where(fn ($q) => $q->where('numero', 'ilike', "%{$search}%")->orWhereHas('familia', fn ($f) => $f->buscar($search)))
                        ->limit(30)->get()->mapWithKeys(fn (Prontuario $p) => [$p->id => $p->rotulo()])->all())
                    ->getOptionLabelUsing(fn ($value) => Prontuario::with('familia.responsavel')->find($value)?->rotulo())
                    ->default(fn () => request()->integer('prontuario') ?: null)
                    ->helperText('Inclui prontuários de outras unidades: o CREAS inicia o PAEFI de famílias referenciadas no CRAS e passa a ver o prontuário.'),
                Select::make('unidade_id')->label('Unidade')->required()->live()
                    ->options(fn () => Suas::unidades()->whereIn('tipo', ['cras', 'creas'])->pluck('nome', 'id'))
                    ->default(fn () => Suas::unidadePadrao())
                    ->afterStateUpdated(fn ($state, $set) => $set('servico', Unidade::find($state)?->tipo === 'creas' ? 'paefi' : 'paif')),
                Select::make('servico')->label('Serviço')->options(Suas::SERVICOS_ACOMPANHAMENTO)->required()
                    ->default(fn () => Unidade::find(Suas::unidadePadrao())?->tipo === 'creas' ? 'paefi' : 'paif'),
                Select::make('tecnico_id')->label('Técnico(a) responsável')->searchable()
                    ->options(fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id'))->default(fn () => auth()->id()),
                DatePicker::make('inicio')->label('Início')->required()->default(today())->maxDate(today()),
                DatePicker::make('reavaliar_em')->label('Reavaliar o plano em')->default(today()->addMonths(3)),
                Textarea::make('objetivos')->label('Objetivos do acompanhamento')->required()->rows(3)->columnSpanFull()
                    ->placeholder('Situações a superar e resultados esperados, pactuados com a família.'),
            ]),
            Section::make('Ações pactuadas')->columnSpanFull()->schema([
                Repeater::make('acoes')->hiddenLabel()->relationship()->defaultItems(0)->addActionLabel('Adicionar ação')
                    ->columns(6)->orderColumn(false)
                    ->schema([
                        TextInput::make('descricao')->label('Ação')->required()->maxLength(300)->columnSpan(3),
                        Select::make('responsavel')->label('Responsável')->options(Suas::RESPONSAVEIS_ACAO)->required()->default('familia'),
                        DatePicker::make('prazo'),
                        Select::make('situacao')->label('Situação')->options(Suas::SITUACOES_ACAO)->required()->default('pendente'),
                        TextInput::make('observacao')->label('Observação')->maxLength(300)->columnSpanFull(),
                    ]),
            ]),
            Section::make('Desligamento')->columns(3)->columnSpanFull()
                ->visible(fn (?Acompanhamento $record) => $record?->situacao === 'desligado')
                ->schema([
                    DatePicker::make('desligado_em')->label('Desligado em')->disabled(),
                    Select::make('motivo_desligamento')->label('Motivo')->options(Suas::MOTIVOS_DESLIGAMENTO)->disabled()->columnSpan(2),
                    Textarea::make('parecer_desligamento')->label('Parecer')->disabled()->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['prontuario.familia.responsavel', 'tecnico', 'unidade'])
                ->withCount(['acoes as acoes_pendentes' => fn ($q) => $q->where('situacao', 'pendente'), 'evolucao'])
                ->addSelect(['ultimo_registro' => Atendimento::selectRaw('max(data)')
                    ->whereColumn('soc_atendimentos.acompanhamento_id', 'soc_acompanhamentos.id')]))
            ->columns([
                TextColumn::make('prontuario.numero')->label('Prontuário')
                    ->description(fn (Acompanhamento $record) => $record->prontuario->familia?->responsavel?->nome),
                TextColumn::make('servico')->label('Serviço')->badge()->formatStateUsing(fn ($state) => Suas::SERVICOS_ACOMPANHAMENTO[$state] ?? $state)
                    ->description(fn (Acompanhamento $record) => $record->unidade?->nome),
                TextColumn::make('tecnico.name')->label('Técnico(a)')->placeholder('—'),
                TextColumn::make('inicio')->label('Início')->date('d/m/Y')->sortable(),
                TextColumn::make('reavaliar_em')->label('Reavaliação')->date('d/m/Y')->placeholder('—')
                    ->color(fn (Acompanhamento $record) => $record->reavaliacaoVencida() ? 'danger' : null),
                TextColumn::make('acoes_pendentes')->label('Ações pendentes')->badge()->color(fn ($state) => $state ? 'warning' : 'success'),
                TextColumn::make('ultimo_registro')->label('Último registro')->dateTime('d/m/Y')->placeholder('Nenhum')
                    ->description(fn (Acompanhamento $record) => "{$record->evolucao_count} atendimento(s)"),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'em_andamento' ? 'Em andamento' : 'Desligado')
                    ->color(fn ($state) => $state === 'em_andamento' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(['em_andamento' => 'Em andamento', 'desligado' => 'Desligado'])->default('em_andamento'),
                SelectFilter::make('servico')->label('Serviço')->options(Suas::SERVICOS_ACOMPANHAMENTO),
                Filter::make('meus')->label('Sou o(a) responsável')->query(fn ($query) => $query->where('tecnico_id', auth()->id())),
                Filter::make('reavaliar')->label('Reavaliação vencida')
                    ->query(fn ($query) => $query->where('situacao', 'em_andamento')->whereDate('reavaliar_em', '<', today())),
            ])
            ->recordActions([static::acaoDesligar(), EditAction::make()->url(fn (Acompanhamento $record) => static::getUrl('edit', ['record' => $record]))])
            ->defaultSort('inicio', 'desc');
    }

    public static function acaoDesligar(): Action
    {
        return Action::make('desligar')->label('Desligar')->icon(Heroicon::OutlinedArrowRightStartOnRectangle)->color('gray')
            ->visible(fn (Acompanhamento $record) => $record->situacao === 'em_andamento' && static::canEdit($record))
            ->schema([
                DatePicker::make('data')->label('Data do desligamento')->required()->default(today())->maxDate(today()),
                Select::make('motivo')->options(Suas::MOTIVOS_DESLIGAMENTO)->required(),
                Textarea::make('parecer')->label('Parecer técnico')->rows(3)->required(),
            ])
            ->action(fn (Acompanhamento $record, array $data) => $record->desligar($data['motivo'], $data['parecer'], $data['data']))
            ->successNotificationTitle('Família desligada do acompanhamento.');
    }

    public static function getRelations(): array
    {
        return [EvolucaoRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcompanhamentos::route('/'),
            'create' => CreateAcompanhamento::route('/create'),
            'edit' => EditAcompanhamento::route('/{record}/edit'),
        ];
    }
}
