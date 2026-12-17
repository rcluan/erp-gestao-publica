<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\AtendimentoResource;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages\CreateEncaminhamento;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages\EditEncaminhamento;
use Modules\AssistenciaSocial\Filament\Resources\Encaminhamentos\Pages\ListEncaminhamentos;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\Encaminhamento;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Encaminhamentos para a rede com acompanhamento do retorno (contrarreferência) e ofício em PDF. */
class EncaminhamentoResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.atendimentos.registrar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Encaminhamento::class;

    protected static ?string $slug = 'social/encaminhamentos';

    protected static ?string $modelLabel = 'encaminhamento';

    protected static ?string $pluralModelLabel = 'encaminhamentos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTopRightOnSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $atrasados = Encaminhamento::visiveisPara(auth()->user())->where('situacao', 'aguardando')->whereDate('prazo_retorno', '<', today())->count();

        return $atrasados ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Aguardando retorno com prazo vencido';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(4)->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                CamposSuas::pessoa('pessoa_id', 'Pessoa encaminhada')->columnSpan(2),
                CamposSuas::unidade()->label('Unidade que encaminha'),
                DatePicker::make('data')->required()->default(today())->maxDate(today()),
                ...AtendimentoResource::camposEncaminhamento(),
            ]),
            Section::make('Retorno')->columns(4)->columnSpanFull()->visibleOn('edit')->schema(static::camposRetorno()),
        ]);
    }

    public static function camposRetorno(): array
    {
        return [
            Select::make('situacao')->label('Situação')->options(Suas::SITUACOES_ENCAMINHAMENTO)->required(),
            DatePicker::make('retorno_em')->label('Data do retorno')->maxDate(today()),
            Textarea::make('retorno')->label('Retorno recebido / observações')->rows(2)->columnSpan(2),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'unidade', 'unidadeDestino']))
            ->columns([
                TextColumn::make('data')->date('d/m/Y')->sortable(),
                TextColumn::make('pessoa.nome')->label('Pessoa')->searchable()
                    ->formatStateUsing(fn ($state, Encaminhamento $record) => $record->pessoa->nomeExibicao()),
                TextColumn::make('destino')->label('Destino')->wrap()->searchable()
                    ->description(fn (Encaminhamento $record) => Suas::AREAS_ENCAMINHAMENTO[$record->area] ?? $record->area),
                TextColumn::make('unidade.nome')->label('Origem')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('prazo_retorno')->label('Prazo')->date('d/m/Y')->placeholder('—')
                    ->color(fn (Encaminhamento $record) => $record->atrasado() ? 'danger' : null),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Suas::SITUACOES_ENCAMINHAMENTO[$state] ?? $state)
                    ->color(fn ($state) => ['aguardando' => 'warning', 'atendido' => 'success', 'nao_atendido' => 'danger', 'sem_retorno' => 'gray'][$state] ?? null),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(Suas::SITUACOES_ENCAMINHAMENTO),
                SelectFilter::make('area')->label('Área')->options(Suas::AREAS_ENCAMINHAMENTO),
                Filter::make('atrasados')->label('Prazo de retorno vencido')
                    ->query(fn ($query) => $query->where('situacao', 'aguardando')->whereDate('prazo_retorno', '<', today())),
            ])
            ->recordActions([
                static::acaoRetorno(),
                Action::make('oficio')->label('Ofício')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Encaminhamento $record) => route('social.documento', ['tipo' => 'encaminhamento', 'id' => $record->id]), shouldOpenInNewTab: true),
                EditAction::make()->url(fn (Encaminhamento $record) => static::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('data', 'desc');
    }

    public static function acaoRetorno(): Action
    {
        return Action::make('retorno')->label('Registrar retorno')->icon(Heroicon::OutlinedArrowUturnLeft)->color('success')
            ->visible(fn (Encaminhamento $record) => $record->situacao === 'aguardando' && auth()->user()->can('social.atendimentos.registrar')
                && $record->visivelPara(auth()->user()))
            ->fillForm(['situacao' => 'atendido', 'retorno_em' => today()->toDateString()])
            ->schema(static::camposRetorno())->modalWidth('2xl')
            ->action(fn (Encaminhamento $record, array $data) => $record->update($data))
            ->successNotificationTitle('Retorno registrado.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEncaminhamentos::route('/'),
            'create' => CreateEncaminhamento::route('/create'),
            'edit' => EditEncaminhamento::route('/{record}/edit'),
        ];
    }
}
