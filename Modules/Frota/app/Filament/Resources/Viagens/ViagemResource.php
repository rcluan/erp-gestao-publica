<?php

namespace Modules\Frota\Filament\Resources\Viagens;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
use Illuminate\Validation\ValidationException;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Filament\Resources\Viagens\Pages\CreateViagem;
use Modules\Frota\Filament\Resources\Viagens\Pages\EditViagem;
use Modules\Frota\Filament\Resources\Viagens\Pages\ListViagens;
use Modules\Frota\Filament\Support\CamposRota;
use Modules\Frota\Models\Viagem;
use Modules\Frota\Support\Finalidades;
use Modules\Frota\Support\Frota;
use UnitEnum;

/** Viagens pontuais: agenda com checagem de choque de veículo/condutor e diário de bordo (hodômetro). */
class ViagemResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'frota.rotas';

    protected static string $permissaoGerenciar = 'frota.viagens.gerenciar';

    protected static ?string $permissaoVisualizar = 'frota.visualizar';

    protected static ?string $model = Viagem::class;

    protected static ?string $slug = 'frota/viagens';

    protected static ?string $modelLabel = 'viagem';

    protected static ?string $pluralModelLabel = 'viagens';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Frota';

    protected static ?int $navigationSort = 80;

    protected static ?string $recordTitleAttribute = 'destino';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                Select::make('finalidade')->options(fn () => Finalidades::todas())->required()->default('administrativa'),
                Select::make('unidade_id')->label('Unidade solicitante')->relationship('unidade', 'nome')->searchable()->preload(),
                TextInput::make('motivo')->required()->maxLength(200)->columnSpan(2),
                TextInput::make('origem')->required()->maxLength(150)->columnSpan(2)->default('Sede'),
                TextInput::make('destino')->required()->maxLength(150)->columnSpan(2),
                DateTimePicker::make('saida_em')->label('Saída')->required()->seconds(false),
                DateTimePicker::make('retorno_previsto_em')->label('Retorno previsto')->required()->seconds(false),
                TextInput::make('passageiros')->numeric()->minValue(0),
                Select::make('situacao')->label('Situação')->options(Frota::SITUACOES_VIAGEM)->required()->default('agendada'),
                CamposRota::veiculo()->columnSpan(2),
                CamposRota::motorista()->columnSpan(2),
                TextInput::make('km_saida')->label('Hodômetro na saída')->numeric()->minValue(0),
                TextInput::make('km_retorno')->label('Hodômetro no retorno')->numeric()->minValue(0),
                Textarea::make('observacoes')->label('Observações')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['veiculo', 'motorista', 'unidade']))
            ->columns([
                TextColumn::make('saida_em')->label('Saída')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('retorno_previsto_em')->label('Retorno')->dateTime('d/m H:i'),
                TextColumn::make('destino')->searchable()->description(fn (Viagem $record) => $record->motivo),
                TextColumn::make('finalidade')->badge()->formatStateUsing(fn ($state) => Finalidades::rotulo($state)),
                TextColumn::make('unidade.nome')->label('Solicitante')->placeholder('—')->toggleable(),
                TextColumn::make('veiculo.placa')->label('Veículo')->placeholder('A definir')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('motorista.nome')->label('Condutor')->placeholder('A definir')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('km')->label('Km')->state(fn (Viagem $record) => $record->kmRodados())->placeholder('—'),
                TextColumn::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => Frota::SITUACOES_VIAGEM[$state] ?? $state)
                    ->color(fn ($state) => ['agendada' => 'info', 'realizada' => 'success', 'cancelada' => 'gray'][$state] ?? null),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(Frota::SITUACOES_VIAGEM),
                SelectFilter::make('finalidade')->options(fn () => Finalidades::todas()),
                SelectFilter::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa'),
                Filter::make('proximas')->label('Próximas')->query(fn ($query) => $query->where('retorno_previsto_em', '>=', now())->where('situacao', 'agendada')),
            ])
            ->recordActions([
                Action::make('concluir')->label('Concluir')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Viagem $record) => $record->situacao === 'agendada' && static::canEdit($record))
                    ->fillForm(fn (Viagem $record) => ['km_saida' => $record->km_saida, 'km_retorno' => $record->km_retorno])
                    ->schema([
                        TextInput::make('km_saida')->label('Hodômetro na saída')->numeric()->required(),
                        TextInput::make('km_retorno')->label('Hodômetro no retorno')->numeric()->required(),
                    ])
                    ->action(function (Viagem $record, array $data) {
                        try {
                            app(AgendaFrota::class)->salvar([...$data, 'situacao' => 'realizada'], $record);
                        } catch (ValidationException $e) {
                            throw static::errosNoFormulario($e, 'mountedActions.0.data');
                        }
                    })
                    ->successNotificationTitle('Viagem concluída.'),
                Action::make('cancelar')->label('Cancelar')->icon(Heroicon::OutlinedXCircle)->color('gray')->requiresConfirmation()
                    ->visible(fn (Viagem $record) => $record->situacao === 'agendada' && static::canEdit($record))
                    ->action(fn (Viagem $record) => $record->update(['situacao' => 'cancelada'])),
                EditAction::make(),
            ])
            ->defaultSort('saida_em', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListViagens::route('/'),
            'create' => CreateViagem::route('/create'),
            'edit' => EditViagem::route('/{record}/edit'),
        ];
    }
}
