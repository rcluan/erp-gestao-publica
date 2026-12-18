<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Beneficios;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Support\Modulos\Modulos;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\AndamentoBeneficio;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\Pages\ManageBeneficios;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Models\TipoBeneficio;
use Modules\AssistenciaSocial\Support\Beneficios;
use UnitEnum;

/** Benefícios eventuais: solicitação → parecer técnico → concessão → entrega, com recibo em PDF. */
class BeneficioResource extends Resource
{
    use RecursoDeModulo {
        getAuthorizationResponse as autorizacaoPadrao;
    }
    use RotuloEmPortugues;

    /** Quem participa de alguma etapa enxerga a lista (as ações de cada etapa checam a própria permissão). */
    public const PERMISSOES = ['social.beneficios.solicitar', 'social.beneficios.parecer', 'social.beneficios.conceder', 'social.beneficios.entregar'];

    protected static string $modulo = 'assistencia-social.beneficios';

    protected static string $permissaoGerenciar = 'social.beneficios.solicitar';

    protected static ?string $model = Beneficio::class;

    protected static ?string $slug = 'social/beneficios';

    protected static ?string $modelLabel = 'benefício eventual';

    protected static ?string $pluralModelLabel = 'benefícios eventuais';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 35;

    public static function getAuthorizationResponse(string $action, ?Model $record = null): Response
    {
        if (in_array($action, ['viewAny', 'view'], true) && Modulos::habilitado(static::$modulo)) {
            return auth()->user()?->canAny(self::PERMISSOES) ? Response::allow() : Response::deny();
        }

        return static::autorizacaoPadrao($action, $record);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** Só dá para editar o pedido antes do parecer. */
    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && $record->situacao === 'solicitado' && $record->visivelPara(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Beneficio::visiveisPara(auth()->user())->whereIn('situacao', ['solicitado', 'com_parecer', 'deferido'])->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pedidos aguardando parecer, decisão ou entrega';
    }

    public static function form(Schema $schema): Schema
    {
        $tipo = fn ($get): ?TipoBeneficio => $get('tipo_id') ? TipoBeneficio::find($get('tipo_id')) : null;

        return $schema->columns(4)->components([
            CamposSuas::pessoa('pessoa_id', 'Requerente')->columnSpan(2),
            CamposSuas::unidade(),
            DatePicker::make('solicitado_em')->label('Solicitado em')->required()->default(today())->maxDate(today()),
            Select::make('tipo_id')->label('Benefício')->required()->live()->columnSpan(2)
                ->options(fn () => TipoBeneficio::where('ativo', true)->orderBy('nome')->get()
                    ->mapWithKeys(fn (TipoBeneficio $t) => [$t->id => "{$t->nome} ({$t->modalidadeRotulo()})"]))
                ->helperText(fn ($get) => $tipo($get)?->regras() ?? 'Os tipos são cadastrados pela gestão, conforme a lei municipal.'),
            TextInput::make('item')->label('Bem ou serviço')->maxLength(150)->columnSpan(1)
                ->visible(fn ($get) => $tipo($get) && ! $tipo($get)->pecuniario())->required(fn ($get) => $tipo($get) && ! $tipo($get)->pecuniario()),
            TextInput::make('quantidade')->numeric()->minValue(1)->maxValue(999)->default(1)
                ->visible(fn ($get) => $tipo($get) && ! $tipo($get)->pecuniario()),
            TextInput::make('valor_solicitado')->label(fn ($get) => $tipo($get)?->pecuniario() ? 'Valor solicitado' : 'Valor estimado')
                ->numeric()->minValue(0)->step(0.01)->prefix('R$')->required(fn ($get) => (bool) $tipo($get)?->pecuniario())
                ->visible(fn ($get) => (bool) $tipo($get)),
            Textarea::make('motivo')->label('Situação que motiva o pedido')->required()->rows(3)->columnSpanFull()
                ->helperText('Dado sensível: só quem participa do fluxo do benefício lê. Não entra na trilha de auditoria.'),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Pedido')->columns(3)->schema([
                TextEntry::make('numero')->label('Nº')->state(fn (Beneficio $r) => $r->numero()),
                TextEntry::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Beneficios::SITUACOES[$state] ?? $state)->color(fn ($state) => Beneficios::CORES[$state] ?? 'gray'),
                TextEntry::make('solicitado_em')->label('Solicitado em')->date('d/m/Y'),
                TextEntry::make('pessoa.nome')->label('Requerente')->state(fn (Beneficio $r) => $r->pessoa->nomeExibicao()),
                TextEntry::make('tipo.nome')->label('Benefício')->helperText(fn (Beneficio $r) => $r->tipo->regras()),
                TextEntry::make('o_que')->label('O que foi pedido')->state(fn (Beneficio $r) => $r->tipo->pecuniario()
                    ? Beneficios::moeda((float) $r->valor_solicitado) : trim("{$r->quantidade} × {$r->item}")),
                TextEntry::make('motivo')->label('Situação que motiva o pedido')->columnSpanFull(),
            ]),
            Section::make('Parecer técnico')->columns(3)->visible(fn (Beneficio $r) => (bool) $r->parecer_em)->schema([
                TextEntry::make('parecer_resultado')->label('Parecer')->badge()
                    ->formatStateUsing(fn ($state) => Beneficios::PARECERES[$state] ?? $state)->color(fn ($state) => $state === 'favoravel' ? 'success' : 'danger'),
                TextEntry::make('parecerista.name')->label('Por'),
                TextEntry::make('parecer_em')->label('Em')->dateTime('d/m/Y H:i'),
                TextEntry::make('parecer')->label('Fundamentação')->columnSpanFull(),
            ]),
            Section::make('Decisão')->columns(3)->visible(fn (Beneficio $r) => (bool) $r->decidido_em)->schema([
                TextEntry::make('decisao')->label('Decisão')->state(fn (Beneficio $r) => $r->situacao === 'indeferido' ? 'Indeferido' : 'Deferido'),
                TextEntry::make('decisor.name')->label('Por'),
                TextEntry::make('decidido_em')->label('Em')->date('d/m/Y'),
                TextEntry::make('concedido')->label('Concedido')->state(fn (Beneficio $r) => $r->situacao === 'indeferido' ? null : $r->descricaoDoQueSeraConcedido())->placeholder('—'),
                TextEntry::make('justificativa')->label('Justificativa')->placeholder('—')->columnSpan(2),
            ]),
            Section::make('Entrega')->columns(3)->visible(fn (Beneficio $r) => (bool) $r->entregue_em)->schema([
                TextEntry::make('entregue_em')->label('Entregue em')->date('d/m/Y'),
                TextEntry::make('recebedor_nome')->label('Recebido por')->description(fn (Beneficio $r) => $r->recebedor_documento),
                TextEntry::make('entregador.name')->label('Entregue por'),
                TextEntry::make('observacao_entrega')->label('Observações')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Cancelamento')->visible(fn (Beneficio $r) => $r->situacao === 'cancelado')->schema([
                TextEntry::make('justificativa')->label('Justificativa'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'tipo', 'unidade']))
            ->columns([
                TextColumn::make('id')->label('Nº')->state(fn (Beneficio $record) => $record->numero())->sortable(),
                TextColumn::make('pessoa.nome')->label('Requerente')->searchable()
                    ->formatStateUsing(fn ($state, Beneficio $record) => $record->pessoa->nomeExibicao()),
                TextColumn::make('tipo.nome')->label('Benefício')->wrap()
                    ->description(fn (Beneficio $record) => $record->tipo->modalidadeRotulo().' · '.$record->descricaoDoQueSeraConcedido()),
                TextColumn::make('solicitado_em')->label('Solicitado')->date('d/m/Y')->sortable(),
                TextColumn::make('unidade.nome')->label('Unidade')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Beneficios::SITUACOES[$state] ?? $state)->color(fn ($state) => Beneficios::CORES[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(Beneficios::SITUACOES),
                SelectFilter::make('tipo_id')->label('Benefício')->options(fn () => TipoBeneficio::orderBy('nome')->pluck('nome', 'id')),
                Filter::make('pendentes')->label('Aguardando alguma etapa')->default()
                    ->query(fn ($query) => $query->whereIn('situacao', ['solicitado', 'com_parecer', 'deferido'])),
            ])
            ->recordActions([
                ViewAction::make()->modalWidth('4xl'),
                static::acaoParecer(),
                static::acaoDeferir(),
                static::acaoEntregar(),
                Action::make('recibo')->label('Recibo')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->visible(fn (Beneficio $record) => $record->situacao === 'entregue')
                    ->url(fn (Beneficio $record) => route('social.documento', ['tipo' => 'beneficio-recibo', 'id' => $record->id]), shouldOpenInNewTab: true),
                ActionGroup::make([
                    EditAction::make()->modalWidth('4xl')->using(function (Beneficio $record, array $data) {
                        try {
                            $record->update($data);

                            return $record;
                        } catch (ValidationException $e) {
                            throw static::errosNoFormulario($e, 'mountedActions.0.data');
                        }
                    }),
                    static::acaoIndeferir(),
                    static::acaoCancelar(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    /** Ação de uma etapa: só aparece para quem tem a permissão, vê a unidade e quando o fluxo está na situação certa. */
    private static function etapa(string $nome, string $rotulo, Heroicon $icone, string $cor, array $permissoes, array $situacoes): Action
    {
        return Action::make($nome)->label($rotulo)->icon($icone)->color($cor)
            ->visible(fn (Beneficio $record) => in_array($record->situacao, $situacoes, true)
                && auth()->user()->canAny($permissoes) && $record->visivelPara(auth()->user()));
    }

    /** Executa o passo e converte as regras de negócio em erros do modal. */
    private static function executar(Closure $passo, string $sucesso): void
    {
        try {
            $passo(app(AndamentoBeneficio::class));
        } catch (ValidationException $e) {
            throw static::errosNoFormulario($e, 'mountedActions.0.data');
        }
        Notification::make()->title($sucesso)->success()->send();
    }

    public static function acaoParecer(): Action
    {
        return static::etapa('parecer', 'Parecer técnico', Heroicon::OutlinedClipboardDocumentCheck, 'warning', ['social.beneficios.parecer'], Beneficios::EM_ANALISE)
            ->modalDescription(fn (Beneficio $record) => "{$record->pessoa->nomeExibicao()} — {$record->tipo->nome}. Situação relatada: {$record->motivo}")
            ->fillForm(fn (Beneficio $record) => ['parecer_resultado' => $record->parecer_resultado, 'parecer' => $record->parecer])
            ->schema([
                Select::make('parecer_resultado')->label('Parecer')->options(Beneficios::PARECERES)->required(),
                Textarea::make('parecer')->label('Fundamentação')->required()->rows(4)
                    ->helperText('Registre a avaliação da vulnerabilidade e o enquadramento nos critérios do benefício.'),
            ])->modalWidth('2xl')->modalSubmitActionLabel('Registrar parecer')
            ->action(fn (Beneficio $record, array $data) => static::executar(
                fn (AndamentoBeneficio $a) => $a->parecer($record, auth()->user(), $data['parecer_resultado'], $data['parecer']), 'Parecer registrado.'));
    }

    public static function acaoDeferir(): Action
    {
        return static::etapa('deferir', 'Deferir', Heroicon::OutlinedCheckCircle, 'success', ['social.beneficios.conceder'], ['com_parecer'])
            ->modalDescription(fn (Beneficio $record) => $record->tipo->regras().' Parecer técnico: '.(Beneficios::PARECERES[$record->parecer_resultado] ?? '—').'.')
            ->fillForm(fn (Beneficio $record) => [
                'valor_concedido' => $record->valor_solicitado,
                'item' => $record->item,
                'quantidade' => $record->quantidade,
            ])
            ->schema(fn (Beneficio $record) => $record->tipo->pecuniario()
                ? [TextInput::make('valor_concedido')->label('Valor concedido')->numeric()->required()->minValue(0.01)->step(0.01)->prefix('R$')]
                : [
                    TextInput::make('item')->label('Bem ou serviço concedido')->required()->maxLength(150),
                    TextInput::make('quantidade')->numeric()->required()->minValue(1)->maxValue(999),
                    TextInput::make('valor_concedido')->label('Valor (opcional)')->numeric()->minValue(0)->step(0.01)->prefix('R$'),
                ])
            ->modalWidth('2xl')->modalSubmitActionLabel('Deferir')
            ->action(fn (Beneficio $record, array $data) => static::executar(
                fn (AndamentoBeneficio $a) => $a->deferir($record, auth()->user(), $data), 'Benefício deferido.'));
    }

    public static function acaoIndeferir(): Action
    {
        return static::etapa('indeferir', 'Indeferir', Heroicon::OutlinedXCircle, 'danger', ['social.beneficios.conceder'], Beneficios::EM_ANALISE)
            ->schema([Textarea::make('justificativa')->required()->rows(3)->maxLength(300)->helperText('Informe o motivo; a pessoa tem direito de saber por que o pedido foi negado.')])
            ->modalWidth('lg')->modalSubmitActionLabel('Indeferir')
            ->action(fn (Beneficio $record, array $data) => static::executar(
                fn (AndamentoBeneficio $a) => $a->indeferir($record, auth()->user(), $data['justificativa']), 'Pedido indeferido.'));
    }

    public static function acaoEntregar(): Action
    {
        return static::etapa('entregar', 'Registrar entrega', Heroicon::OutlinedHandRaised, 'primary', ['social.beneficios.entregar'], ['deferido'])
            ->modalDescription(fn (Beneficio $record) => "Concedido: {$record->descricaoDoQueSeraConcedido()}.")
            ->fillForm(fn (Beneficio $record) => ['entregue_em' => today()->toDateString(), 'recebedor_nome' => $record->pessoa->nomeExibicao(), 'recebedor_documento' => $record->pessoa->cpf])
            ->schema([
                DatePicker::make('entregue_em')->label('Data da entrega')->required()->maxDate(today()),
                TextInput::make('recebedor_nome')->label('Recebido por')->required()->maxLength(150),
                TextInput::make('recebedor_documento')->label('CPF / documento de quem recebeu')->maxLength(30),
                Textarea::make('observacao_entrega')->label('Observações')->rows(2)->maxLength(300),
            ])->modalWidth('2xl')->modalSubmitActionLabel('Registrar entrega')
            ->action(fn (Beneficio $record, array $data) => static::executar(
                fn (AndamentoBeneficio $a) => $a->entregar($record, auth()->user(), $data), 'Entrega registrada. O recibo já pode ser impresso.'));
    }

    public static function acaoCancelar(): Action
    {
        return static::etapa('cancelar', 'Cancelar pedido', Heroicon::OutlinedNoSymbol, 'gray', ['social.beneficios.solicitar', 'social.beneficios.conceder'], ['solicitado', 'com_parecer', 'deferido'])
            ->schema([Textarea::make('justificativa')->required()->rows(3)->maxLength(300)])
            ->modalWidth('lg')->modalSubmitActionLabel('Cancelar pedido')
            ->action(fn (Beneficio $record, array $data) => static::executar(
                fn (AndamentoBeneficio $a) => $a->cancelar($record, auth()->user(), $data['justificativa']), 'Pedido cancelado.'));
    }

    public static function getPages(): array
    {
        return ['index' => ManageBeneficios::route('/')];
    }
}
