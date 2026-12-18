<?php

namespace Modules\Frota\Filament\Resources\Rotas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Frota\Filament\Resources\Rotas\Pages\CreateRota;
use Modules\Frota\Filament\Resources\Rotas\Pages\EditRota;
use Modules\Frota\Filament\Resources\Rotas\Pages\ListRotas;
use Modules\Frota\Filament\Support\CamposRota;
use Modules\Frota\Models\Rota;
use Modules\Frota\Support\Finalidades;
use Modules\Frota\Support\Frota;
use UnitEnum;

/** Visão geral das rotas de todas as secretarias. Rotas de módulos (ex.: escolares) são editadas no módulo dono. */
class RotaResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'frota.rotas';

    protected static string $permissaoGerenciar = 'frota.rotas.gerenciar';

    protected static ?string $permissaoVisualizar = 'frota.visualizar';

    protected static ?string $model = Rota::class;

    protected static ?string $slug = 'frota/rotas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Frota';

    protected static ?int $navigationSort = 83;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function canEdit(Model $record): bool
    {
        return ! $record->gerenciadaPorModulo() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return ! $record->gerenciadaPorModulo() && parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                Select::make('finalidade')->options(Finalidades::livres())->required()->default('administrativa'),
                TextInput::make('codigo')->label('Código')->required()->maxLength(20),
                TextInput::make('nome')->required()->maxLength(150)->columnSpan(2),
                Select::make('unidade_id')->label('Secretaria / unidade responsável')->relationship('unidade', 'nome')->searchable()->preload()->columnSpan(2),
                ...CamposRota::operacao(),
                Toggle::make('ativo')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['veiculo', 'motorista', 'unidade']))
            ->recordUrl(fn (Rota $record) => static::urlDaRota($record))
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->sortable(),
                TextColumn::make('nome')->searchable(),
                TextColumn::make('finalidade')->badge()->formatStateUsing(fn ($state) => Finalidades::rotulo($state)),
                TextColumn::make('unidade.nome')->label('Responsável')->placeholder('—')->toggleable(),
                TextColumn::make('turno')->formatStateUsing(fn ($state) => Frota::TURNOS[$state] ?? $state)->placeholder('—'),
                TextColumn::make('veiculo.placa')->label('Veículo')->placeholder('Sem veículo')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('motorista.nome')->label('Condutor')->placeholder('Sem condutor')->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('km_diario')->label('Km/dia'),
            ])
            ->filters([
                SelectFilter::make('finalidade')->options(fn () => Finalidades::todas()),
                SelectFilter::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa'),
                SelectFilter::make('ativo')->options([1 => 'Ativas', 0 => 'Inativas'])->default(1),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('codigo');
    }

    /** Rotas de módulo abrem na tela do módulo dono (se o usuário puder); as demais, aqui. */
    public static function urlDaRota(Rota $rota): ?string
    {
        $dono = Finalidades::resourceDe($rota->finalidade);
        if ($dono) {
            return $dono::canEdit($dono::getModel()::find($rota->getKey()) ?? $rota) ? $dono::getUrl('edit', ['record' => $rota->getKey()]) : null;
        }

        return static::canEdit($rota) ? static::getUrl('edit', ['record' => $rota]) : null;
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
