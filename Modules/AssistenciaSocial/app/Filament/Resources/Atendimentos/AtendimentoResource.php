<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Atendimentos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Unidade;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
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
use Illuminate\Support\HtmlString;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages\CreateAtendimento;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages\EditAtendimento;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages\ListAtendimentos;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Atendimentos individuais/familiares (acolhida, particularizado, acompanhamento), com encaminhamentos. */
class AtendimentoResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.atendimentos.registrar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Atendimento::class;

    protected static ?string $slug = 'social/atendimentos';

    protected static ?string $modelLabel = 'atendimento';

    protected static ?string $pluralModelLabel = 'atendimentos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    /** Só quem registrou edita (ou a gestão da rede); atendimento não se exclui — corrige-se. */
    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return parent::canEdit($record) && ($record->user_id === $user?->id || Suas::veTodaRede($user));
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                CamposSuas::pessoa()->columnSpan(2)->default(fn () => request()->integer('pessoa') ?: null),
                DateTimePicker::make('data')->label('Data e hora')->required()->seconds(false)->default(now())->maxDate(now()->endOfDay()),
                CamposSuas::unidade(),
                Select::make('tipo')->options(Suas::TIPOS_ATENDIMENTO)->required()
                    ->default(fn () => array_key_exists((string) request()->query('tipo'), Suas::TIPOS_ATENDIMENTO) ? request()->query('tipo') : 'particularizado')
                    ->helperText('"Acompanhamento familiar" entra na evolução do plano PAIF/PAEFI em andamento.'),
                Select::make('forma')->options(Suas::FORMAS_ATENDIMENTO)->required()->default('presencial'),
                CamposSuas::servico()->columnSpan(2),
                CheckboxList::make('demandas')->label('Demandas apresentadas')->options(Suas::DEMANDAS)->columns(3)->columnSpanFull(),
                Textarea::make('descricao')->label('Relato do atendimento (sigiloso)')->rows(6)->columnSpanFull()
                    ->helperText('Visível somente à equipe técnica da unidade. Fica cifrado no banco de dados.')
                    ->visible(fn (?Atendimento $record) => $record ? $record->relatoVisivelPara(auth()->user()) : auth()->user()->can('social.prontuario.visualizar')),
            ]),
            Section::make('Encaminhamentos')->columnSpanFull()->collapsible()->schema([
                Repeater::make('encaminhamentos')->hiddenLabel()->relationship()->defaultItems(0)->addActionLabel('Adicionar encaminhamento')
                    ->columns(4)->deletable(false)
                    ->schema(static::camposEncaminhamento()),
            ]),
        ]);
    }

    /** Campos de encaminhamento (usados aqui e no cadastro avulso). */
    public static function camposEncaminhamento(): array
    {
        return [
            Select::make('area')->label('Área')->options(Suas::AREAS_ENCAMINHAMENTO)->required()->live(),
            Select::make('unidade_destino_id')->label('Unidade do órgão (opcional)')->searchable()
                ->options(fn () => Unidade::where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
            TextInput::make('destino')->label('Serviço / órgão de destino')->maxLength(200)->columnSpan(2)
                ->required(fn ($get) => blank($get('unidade_destino_id')))
                ->placeholder('Ex.: UBS Vila Alta, Conselho Tutelar, agência do INSS'),
            Textarea::make('motivo')->required()->rows(2)->columnSpan(3),
            DatePicker::make('prazo_retorno')->label('Prazo para retorno')->default(today()->addDays(30)),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'unidade', 'usuario']))
            ->columns([
                TextColumn::make('data')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('pessoa.nome')->label('Pessoa')
                    ->formatStateUsing(fn ($state, Atendimento $record) => $record->pessoa->nomeExibicao())
                    ->description(fn (Atendimento $record) => $record->familia_id ? "Família #{$record->familia_id}" : 'Sem família')
                    ->searchable(),
                TextColumn::make('tipo')->formatStateUsing(fn ($state) => Suas::TIPOS_ATENDIMENTO[$state] ?? $state)
                    ->description(fn (Atendimento $record) => Suas::FORMAS_ATENDIMENTO[$record->forma] ?? $record->forma),
                TextColumn::make('servico')->label('Serviço')->formatStateUsing(fn ($state) => strtok(Suas::SERVICOS[$state] ?? $state, '—'))->wrap(),
                TextColumn::make('demandas')->badge()->color('gray')->formatStateUsing(fn ($state) => Suas::DEMANDAS[$state] ?? $state)
                    ->limitList(2)->toggleable(),
                TextColumn::make('unidade.nome')->label('Unidade')->toggleable(),
                TextColumn::make('usuario.name')->label('Atendido por')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('unidade_id')->label('Unidade')->options(fn () => Suas::unidades()->pluck('nome', 'id')),
                SelectFilter::make('servico')->label('Serviço')->options(Suas::SERVICOS),
                SelectFilter::make('tipo')->options(Suas::TIPOS_ATENDIMENTO),
                Filter::make('periodo')->schema([
                    DatePicker::make('de')->label('De'),
                    DatePicker::make('ate')->label('Até'),
                ])->columns(2)
                    ->query(fn ($query, array $data) => $query
                        ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('data', '>=', $d))
                        ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('data', '<=', $d))),
                Filter::make('meus')->label('Registrados por mim')->query(fn ($query) => $query->where('user_id', auth()->id())),
            ])
            ->recordActions([
                static::acaoRelato(),
                EditAction::make()->url(fn (Atendimento $record) => static::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('data', 'desc');
    }

    /** Leitura do relato sigiloso em modal (registra o acesso no prontuário). */
    public static function acaoRelato(): Action
    {
        return Action::make('relato')->label('Relato')->icon(Heroicon::OutlinedEye)->color('gray')
            ->visible(fn (Atendimento $record) => filled($record->descricao) && $record->relatoVisivelPara(auth()->user()))
            ->modalHeading(fn (Atendimento $record) => 'Relato — '.$record->data->format('d/m/Y H:i'))
            ->mountUsing(fn (Atendimento $record) => $record->prontuario?->registrarAcesso('visualizar'))
            ->modalContent(fn (Atendimento $record) => new HtmlString('<div style="white-space: pre-wrap">'.e($record->descricao).'</div>'))
            ->modalSubmitAction(false)->modalCancelActionLabel('Fechar');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAtendimentos::route('/'),
            'create' => CreateAtendimento::route('/create'),
            'edit' => EditAtendimento::route('/{record}/edit'),
        ];
    }
}
