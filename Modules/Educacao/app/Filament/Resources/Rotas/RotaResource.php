<?php

namespace Modules\Educacao\Filament\Resources\Rotas;

use App\Filament\Concerns\RecursoDeModulo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Rotas\Pages\CreateRota;
use Modules\Educacao\Filament\Resources\Rotas\Pages\EditRota;
use Modules\Educacao\Filament\Resources\Rotas\Pages\ListRotas;
use Modules\Educacao\Filament\Resources\Rotas\RelationManagers\AlunosRotaRelationManager;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Motorista;
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Models\Veiculo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class RotaResource extends Resource
{
    use RecursoDeModulo;

    protected static string $modulo = 'educacao.transporte';

    protected static string $permissaoGerenciar = 'edu.transporte.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.relatorios.visualizar';

    protected static ?string $model = Rota::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Transporte';

    protected static ?int $navigationSort = 70;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                Select::make('ano_letivo_id')->label('Ano letivo')->required()
                    ->options(fn () => AnoLetivo::where('situacao', '!=', 'encerrado')->orderByDesc('ano')->pluck('ano', 'id'))
                    ->default(fn () => AnoLetivo::corrente()?->id),
                TextInput::make('codigo')->label('Código')->required()->maxLength(20),
                TextInput::make('nome')->required()->maxLength(150)->columnSpan(2)->placeholder('Ex.: Sítio Boa Vista — Sede'),
                Select::make('turno')->options(Edu::TURNOS)->required(),
                Select::make('zona')->label('Zona atendida')->options(Edu::ZONAS)->required()->default('rural'),
                Select::make('poder_publico')->label('Poder público responsável')->options(Edu::PODER_PUBLICO)->required()->default('municipal'),
                TextInput::make('saida_prevista')->label('Saída prevista')->type('time'),
                Select::make('veiculo_id')->label('Veículo')->searchable()->columnSpan(2)
                    ->options(fn () => Veiculo::where('ativo', true)->orderBy('placa')->get()->mapWithKeys(fn (Veiculo $v) => [$v->id => $v->rotulo()])),
                Select::make('motorista_id')->label('Condutor')->searchable()->columnSpan(2)
                    ->options(fn () => Motorista::where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
                Select::make('escolas')->label('Escolas atendidas')->relationship('escolas', 'nome')->multiple()->preload()->required()->columnSpan(3)
                    ->options(fn () => Escola::where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
                TextInput::make('km_diario')->label('Km por dia (ida e volta)')->numeric()->minValue(0),
                Textarea::make('itinerario')->label('Itinerário / pontos de parada')->rows(3)->columnSpanFull(),
                Toggle::make('ativo')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['veiculo', 'motorista', 'escolas'])->withCount('alunosAtivos'))
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->sortable(),
                TextColumn::make('nome')->searchable(),
                TextColumn::make('turno')->formatStateUsing(fn ($state) => Edu::TURNOS[$state] ?? $state),
                TextColumn::make('escolas.nome')->label('Escolas')->listWithLineBreaks()->limitList(2),
                TextColumn::make('veiculo.placa')->label('Veículo')->placeholder('Sem veículo')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('motorista.nome')->label('Condutor')->placeholder('Sem condutor')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('alunos_ativos_count')->label('Ocupação')->badge()
                    ->formatStateUsing(fn ($state, Rota $record) => $record->veiculo ? "{$state}/{$record->capacidade()}" : (string) $state)
                    ->color(fn ($state, Rota $record) => ! $record->veiculo ? 'gray' : ($state > $record->capacidade() ? 'danger' : ($state >= $record->capacidade() * 0.9 ? 'warning' : 'success'))),
                TextColumn::make('km_diario')->label('Km/dia'),
            ])
            ->filters([
                SelectFilter::make('ano_letivo_id')->label('Ano letivo')
                    ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id),
                SelectFilter::make('turno')->options(Edu::TURNOS),
                SelectFilter::make('zona')->options(Edu::ZONAS),
            ])
            ->recordActions([
                Action::make('lista')->label('Lista')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Rota $record) => route('educacao.documento', ['tipo' => 'lista-rota', 'id' => $record->id]), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->defaultSort('codigo');
    }

    public static function getRelations(): array
    {
        return [AlunosRotaRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRotas::route('/'),
            'create' => CreateRota::route('/create'),
            'edit' => EditRota::route('/{record}/edit'),
        ];
    }
}
