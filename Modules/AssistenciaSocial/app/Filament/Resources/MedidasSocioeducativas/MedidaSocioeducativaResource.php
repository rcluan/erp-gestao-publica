<?php

namespace Modules\AssistenciaSocial\Filament\Resources\MedidasSocioeducativas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\MedidasSocioeducativas\Pages\ManageMedidasSocioeducativas;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Medidas socioeducativas em meio aberto (LA/PSC): prazo, PIA e encerramento. */
class MedidaSocioeducativaResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.prontuario.gerenciar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = MedidaSocioeducativa::class;

    protected static ?string $slug = 'social/medidas-socioeducativas';

    protected static ?string $modelLabel = 'medida socioeducativa';

    protected static ?string $pluralModelLabel = 'medidas socioeducativas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 65;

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
            CamposSuas::pessoa('pessoa_id', 'Adolescente')->columnSpan(2),
            CamposSuas::unidade(),
            Select::make('tipo')->label('Medida')->options(Suas::TIPOS_MSE)->required()->live(),
            TextInput::make('prazo_meses')->label('Prazo (meses)')->numeric()->required()->minValue(1)
                ->maxValue(fn ($get) => $get('tipo') === 'psc' ? 6 : 36)
                ->helperText(fn ($get) => $get('tipo') === 'psc' ? 'PSC: até 6 meses (ECA, art. 117).' : 'LA: mínimo de 6 meses (ECA, art. 118).')
                ->minValue(fn ($get) => $get('tipo') === 'la' ? 6 : 1),
            Select::make('tecnico_id')->label('Técnico(a) de referência')->searchable()
                ->options(fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id'))->default(fn () => auth()->id()),
            TextInput::make('processo')->label('Nº do processo')->maxLength(40),
            TextInput::make('orgao_determinante')->label('Juízo / vara')->maxLength(150)->columnSpan(2)->placeholder('Ex.: Vara da Infância e Juventude'),
            DatePicker::make('determinada_em')->label('Determinada em')->required()->maxDate(today()),
            DatePicker::make('inicio')->label('Início do cumprimento')->maxDate(today()),
            DatePicker::make('pia_em')->label('PIA elaborado em')->maxDate(today()),
            TextInput::make('horas_semanais')->label('Horas semanais (PSC)')->numeric()->minValue(1)->maxValue(8)
                ->visible(fn ($get) => $get('tipo') === 'psc'),
            TextInput::make('local_psc')->label('Local da prestação de serviços')->maxLength(150)->columnSpan(2)
                ->visible(fn ($get) => $get('tipo') === 'psc'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'tecnico']))
            ->columns([
                TextColumn::make('pessoa.nome')->label('Adolescente')->searchable()
                    ->formatStateUsing(fn ($state, MedidaSocioeducativa $record) => $record->pessoa->nomeExibicao())
                    ->description(fn (MedidaSocioeducativa $record) => $record->pessoa->idade() !== null ? $record->pessoa->idade().' anos' : null),
                TextColumn::make('tipo')->label('Medida')->badge()->formatStateUsing(fn ($state) => strtoupper($state))
                    ->description(fn (MedidaSocioeducativa $record) => $record->processo ? "Proc. {$record->processo}" : null),
                TextColumn::make('inicio')->label('Início')->date('d/m/Y')->placeholder('Não iniciada'),
                TextColumn::make('termino')->label('Término previsto')->state(fn (MedidaSocioeducativa $record) => $record->terminoPrevisto())->date('d/m/Y')->placeholder('—')
                    ->color(fn ($state, MedidaSocioeducativa $record) => $record->situacao === 'em_cumprimento' && $state && $state->lte(today()->addDays(30)) ? 'warning' : null),
                TextColumn::make('pia_em')->label('PIA')->date('d/m/Y')
                    ->placeholder(fn (MedidaSocioeducativa $record) => $record->piaAtrasado() ? 'Atrasado' : 'Pendente')
                    ->color(fn (MedidaSocioeducativa $record) => $record->piaAtrasado() ? 'danger' : null),
                TextColumn::make('tecnico.name')->label('Técnico(a)')->placeholder('—'),
                TextColumn::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => Suas::SITUACOES_MSE[$state] ?? $state)
                    ->color(fn ($state) => ['aguardando' => 'info', 'em_cumprimento' => 'warning', 'cumprida' => 'success', 'descumprida' => 'danger'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(Suas::SITUACOES_MSE),
                SelectFilter::make('tipo')->label('Medida')->options(Suas::TIPOS_MSE),
                Filter::make('pia_atrasado')->label('PIA atrasado')
                    ->query(fn ($query) => $query->where('situacao', 'em_cumprimento')->whereNull('pia_em')->whereDate('inicio', '<', today()->subDays(MedidaSocioeducativa::DIAS_PIA))),
            ])
            ->recordActions([
                Action::make('encerrar')->label('Encerrar')->icon(Heroicon::OutlinedCheckCircle)->color('gray')
                    ->visible(fn (MedidaSocioeducativa $record) => in_array($record->situacao, ['aguardando', 'em_cumprimento'], true) && static::canEdit($record))
                    ->schema([
                        Select::make('situacao')->label('Resultado')->options(array_intersect_key(Suas::SITUACOES_MSE, array_flip(['cumprida', 'descumprida', 'extinta'])))->required(),
                        DatePicker::make('encerrada_em')->label('Data')->required()->default(today())->maxDate(today()),
                        TextInput::make('motivo_encerramento')->label('Observação')->maxLength(200),
                    ])
                    ->action(fn (MedidaSocioeducativa $record, array $data) => $record->update($data))
                    ->successNotificationTitle('Medida encerrada.'),
                EditAction::make(),
            ])
            ->defaultSort('determinada_em', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMedidasSocioeducativas::route('/')];
    }
}
