<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Visitas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\VisitasDomiciliares;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\Pages\CreateVisita;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\Pages\EditVisita;
use Modules\AssistenciaSocial\Filament\Resources\Visitas\Pages\ListVisitas;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\Visita;
use Modules\AssistenciaSocial\Support\Suas;
use Modules\Frota\Support\Frota;
use UnitEnum;

/** Agenda de visitas domiciliares; a realização vira atendimento e o veículo pode ser pedido à Frota. */
class VisitaResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.atendimentos.registrar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Visita::class;

    protected static ?string $slug = 'social/visitas';

    protected static ?string $modelLabel = 'visita domiciliar';

    protected static ?string $pluralModelLabel = 'visitas domiciliares';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 40;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && $record->situacao === 'agendada';
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columns(3)->columnSpanFull()->schema([
                CamposSuas::familia()->columnSpan(2)->default(fn () => request()->integer('familia') ?: null),
                CamposSuas::unidade(),
                DateTimePicker::make('prevista_para')->label('Data e hora')->required()->seconds(false)->minutesStep(15),
                TextInput::make('objetivo')->required()->maxLength(200)->columnSpan(2)
                    ->default(fn () => request()->boolean('busca_ativa') ? 'Busca ativa: frequência escolar abaixo do mínimo (Bolsa Família)' : null)
                    ->placeholder('Ex.: acompanhamento PAIF, verificação de denúncia, busca ativa'),
                Select::make('tecnicos_ids')->label('Técnicos(as) que farão a visita')->multiple()->searchable()->columnSpanFull()
                    ->options(fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => [auth()->id()]),
            ]),
            Section::make('Veículo')->columns(3)->columnSpanFull()->visibleOn('create')
                ->visible(fn () => VisitasDomiciliares::podeSolicitarVeiculo())
                ->description('O pedido entra na agenda de viagens da Frota com veículo e condutor "a definir".')
                ->schema([
                    Toggle::make('solicitar_veiculo')->label('Solicitar veículo à Frota')->live()->inline(false),
                    TextInput::make('horas_veiculo')->label('Duração prevista (horas)')->numeric()->minValue(1)->maxValue(12)
                        ->default(VisitasDomiciliares::HORAS_VEICULO)->visible(fn ($get) => $get('solicitar_veiculo')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['familia.responsavel', 'familia.endereco', 'tecnicos', 'viagem.veiculo', 'unidade']))
            ->columns([
                TextColumn::make('prevista_para')->label('Quando')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('familia.responsavel.nome')->label('Família')
                    ->formatStateUsing(fn ($state, Visita $record) => $record->familia?->rotulo())
                    ->description(fn (Visita $record) => $record->familia?->endereco?->bairro),
                TextColumn::make('objetivo')->wrap(),
                TextColumn::make('tecnicos.name')->label('Técnicos(as)')->listWithLineBreaks()->placeholder('—'),
                TextColumn::make('veiculo')->label('Veículo')->placeholder('—')
                    ->state(fn (Visita $record) => match (true) {
                        ! $record->viagem => null,
                        $record->viagem->situacao === 'cancelada' => 'Viagem cancelada',
                        (bool) $record->viagem->veiculo => $record->viagem->veiculo->placa,
                        default => 'Solicitado (a definir)',
                    })
                    ->color(fn ($state) => $state === 'Solicitado (a definir)' ? 'warning' : null),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Suas::SITUACOES_VISITA[$state] ?? $state)
                    ->color(fn ($state) => ['agendada' => 'info', 'realizada' => 'success', 'nao_realizada' => 'warning', 'cancelada' => 'gray'][$state] ?? null)
                    ->description(fn (Visita $record) => $record->motivo_nao_realizacao),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(Suas::SITUACOES_VISITA),
                SelectFilter::make('unidade_id')->label('Unidade')->options(fn () => Suas::unidades()->pluck('nome', 'id')),
                Filter::make('minhas')->label('Minhas visitas')
                    ->query(fn ($query) => $query->whereHas('tecnicos', fn ($t) => $t->whereKey(auth()->id()))),
                Filter::make('proximas')->label('Próximos 7 dias')
                    ->query(fn ($query) => $query->where('situacao', 'agendada')->whereBetween('prevista_para', [today(), today()->addDays(7)->endOfDay()])),
            ])
            ->recordActions([
                static::acaoRealizar(),
                Action::make('nao_realizada')->label('Não realizada')->icon(Heroicon::OutlinedExclamationTriangle)->color('warning')
                    ->visible(fn (Visita $record) => $record->situacao === 'agendada' && static::canEdit($record))
                    ->schema([TextInput::make('motivo')->required()->maxLength(200)->placeholder('Ex.: família ausente, endereço não localizado')])
                    ->action(fn (Visita $record, array $data) => app(VisitasDomiciliares::class)->encerrar($record, 'nao_realizada', $data['motivo'])),
                Action::make('veiculo')->label('Pedir veículo')->icon(Heroicon::OutlinedTruck)->color('gray')
                    ->visible(fn (Visita $record) => $record->situacao === 'agendada' && ! $record->viagem_id && static::canEdit($record)
                        && VisitasDomiciliares::podeSolicitarVeiculo())
                    ->requiresConfirmation()->modalDescription('A viagem entra na agenda da Frota com veículo e condutor a definir.')
                    ->action(fn (Visita $record) => app(VisitasDomiciliares::class)->solicitarVeiculo($record))
                    ->successNotificationTitle('Veículo solicitado à Frota.'),
                Action::make('cancelar')->label('Cancelar')->icon(Heroicon::OutlinedXCircle)->color('gray')->requiresConfirmation()
                    ->modalDescription('Se houver viagem solicitada à Frota e ainda agendada, ela também será cancelada.')
                    ->visible(fn (Visita $record) => $record->situacao === 'agendada' && static::canEdit($record))
                    ->action(fn (Visita $record) => app(VisitasDomiciliares::class)->encerrar($record, 'cancelada')),
                EditAction::make()->url(fn (Visita $record) => static::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('prevista_para', 'desc');
    }

    public static function acaoRealizar(): Action
    {
        return Action::make('realizar')->label('Registrar visita')->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->visible(fn (Visita $record) => $record->situacao === 'agendada' && static::canEdit($record))
            ->fillForm(fn (Visita $record) => ['data' => $record->prevista_para, 'pessoa_id' => $record->familia?->responsavel_id, 'tipo' => 'particularizado'])
            ->schema(fn (Visita $record) => [
                DateTimePicker::make('data')->label('Realizada em')->required()->seconds(false)->maxDate(now()->endOfDay()),
                Select::make('pessoa_id')->label('Pessoa de referência no atendimento')->required()
                    ->options(Pessoa::where('familia_id', $record->familia_id)->orderBy('nome')->pluck('nome', 'id')),
                Select::make('tipo')->options(Suas::TIPOS_ATENDIMENTO)->required(),
                Select::make('servico')->label('Serviço')->required()->options(Suas::servicosDaUnidade($record->unidade)),
                CheckboxList::make('demandas')->label('Demandas identificadas')->options(Suas::DEMANDAS)->columns(2),
                Textarea::make('descricao')->label('Relato da visita (sigiloso)')->rows(5)
                    ->visible(fn () => auth()->user()->can('social.prontuario.visualizar')),
            ])
            ->action(function (Visita $record, array $data) {
                try {
                    app(VisitasDomiciliares::class)->realizar($record, $data);
                } catch (ValidationException $e) {
                    throw static::errosNoFormulario($e, 'mountedActions.0.data');
                }
            })
            ->successNotificationTitle('Visita registrada como atendimento.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVisitas::route('/'),
            'create' => CreateVisita::route('/create'),
            'edit' => EditVisita::route('/{record}/edit'),
        ];
    }
}
