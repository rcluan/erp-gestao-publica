<?php

namespace Modules\Educacao\Filament\Resources\Veiculos;

use App\Filament\Concerns\RecursoDeModulo;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Veiculos\Pages\ManageVeiculos;
use Modules\Educacao\Models\Veiculo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class VeiculoResource extends Resource
{
    use RecursoDeModulo;

    protected static string $modulo = 'educacao.transporte';

    protected static string $permissaoGerenciar = 'edu.transporte.gerenciar';

    protected static ?string $model = Veiculo::class;

    protected static ?string $modelLabel = 'veículo';

    protected static ?string $pluralModelLabel = 'veículos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Transporte';

    protected static ?int $navigationSort = 71;

    protected static ?string $recordTitleAttribute = 'placa';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('placa')->required()->maxLength(10)->unique(ignoreRecord: true),
            TextInput::make('descricao')->label('Marca / modelo')->required()->maxLength(120)->columnSpan(2),
            Select::make('tipo')->options(Edu::TIPOS_VEICULO)->required(),
            TextInput::make('capacidade')->label('Lugares')->numeric()->minValue(1)->required(),
            TextInput::make('ano_fabricacao')->label('Ano de fabricação')->numeric()->minValue(1980)->maxValue(now()->year + 1),
            Select::make('propriedade')->options(Edu::PROPRIEDADES_VEICULO)->required()->default('proprio')->live(),
            TextInput::make('empresa')->label('Empresa contratada')->maxLength(150)->columnSpan(2)
                ->visible(fn ($get) => $get('propriedade') === 'terceirizado'),
            DatePicker::make('vistoria_validade')->label('Vistoria válida até')->helperText('Inspeção semestral (CTB, art. 136).'),
            Toggle::make('acessivel')->label('Acessível (PcD)')->inline(false),
            Toggle::make('ativo')->default(true)->inline(false),
            Textarea::make('observacoes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placa')->searchable()->sortable(),
                TextColumn::make('descricao')->label('Veículo')->searchable(),
                TextColumn::make('tipo')->formatStateUsing(fn ($state) => Edu::TIPOS_VEICULO[$state] ?? $state),
                TextColumn::make('capacidade')->label('Lugares'),
                TextColumn::make('propriedade')->formatStateUsing(fn ($state) => $state === 'proprio' ? 'Próprio' : 'Terceirizado'),
                TextColumn::make('vistoria_validade')->label('Vistoria até')->date('d/m/Y')->badge()
                    ->color(fn (Veiculo $record) => $record->vistoriaVencida() ? 'danger' : 'success')->placeholder('Não informada'),
                IconColumn::make('acessivel')->label('Acessível')->boolean(),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([SelectFilter::make('tipo')->options(Edu::TIPOS_VEICULO), SelectFilter::make('propriedade')->options(Edu::PROPRIEDADES_VEICULO)])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('placa');
    }

    public static function getPages(): array
    {
        return ['index' => ManageVeiculos::route('/')];
    }
}
