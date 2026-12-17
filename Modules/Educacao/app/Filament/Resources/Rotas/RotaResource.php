<?php

namespace Modules\Educacao\Filament\Resources\Rotas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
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
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Support\Edu;
use Modules\Frota\Filament\Support\CamposRota;
use UnitEnum;

class RotaResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'educacao.transporte';

    protected static string $permissaoGerenciar = 'edu.transporte.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.relatorios.visualizar';

    protected static ?string $model = Rota::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Transporte';

    protected static ?int $navigationSort = 70;

    protected static ?string $slug = 'rotas-escolares';

    protected static ?string $modelLabel = 'rota escolar';

    protected static ?string $pluralModelLabel = 'rotas escolares';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                // Dados escolares (edu_rotas); veículo, condutor e itinerário ficam na rota da frota
                Group::make()->relationship('escolar')->columns(3)->columnSpan(3)->schema([
                    Select::make('ano_letivo_id')->label('Ano letivo')->required()
                        ->options(fn () => AnoLetivo::where('situacao', '!=', 'encerrado')->orderByDesc('ano')->pluck('ano', 'id'))
                        ->default(fn () => AnoLetivo::corrente()?->id),
                    Select::make('zona')->label('Zona atendida')->options(Edu::ZONAS)->required()->default('rural'),
                    Select::make('poder_publico')->label('Poder público responsável')->options(Edu::PODER_PUBLICO)->required()->default('municipal'),
                ]),
                TextInput::make('codigo')->label('Código')->required()->maxLength(20)
                    ->rule(fn ($get, ?Rota $record) => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                        $repetida = Rota::doAno((int) $get('escolar.ano_letivo_id'))->where('codigo', $value)
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();
                        if ($repetida) {
                            $fail('Já existe uma rota com este código no ano letivo.');
                        }
                    }),
                TextInput::make('nome')->required()->maxLength(150)->columnSpan(3)->placeholder('Ex.: Sítio Boa Vista — Sede'),
                ...CamposRota::operacao(exigeTurno: true),
                Select::make('escolas')->label('Escolas atendidas')->relationship('escolas', 'nome')->multiple()->preload()->required()->columnSpan(3)
                    ->options(fn () => Escola::where('ativo', true)->orderBy('nome')->pluck('nome', 'id')),
                Toggle::make('ativo')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['veiculo', 'motorista', 'escolas', 'escolar'])->withCount('alunosAtivos'))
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
                    ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id)
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null) ? $query->doAno((int) $data['value']) : $query),
                SelectFilter::make('turno')->options(Edu::TURNOS),
                SelectFilter::make('zona')->options(Edu::ZONAS)
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('escolar', fn ($q) => $q->where('zona', $data['value'])) : $query),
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
