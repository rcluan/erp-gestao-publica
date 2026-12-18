<?php

namespace Modules\Frota\Filament\Resources\Motoristas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Frota\Filament\Resources\Motoristas\Pages\ManageMotoristas;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Support\Frota;
use UnitEnum;

class MotoristaResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'frota.cadastros';

    protected static string $permissaoGerenciar = 'frota.cadastros.gerenciar';

    protected static ?string $permissaoVisualizar = 'frota.visualizar';

    protected static ?string $model = Motorista::class;

    protected static ?string $slug = 'frota/condutores';

    protected static ?string $modelLabel = 'condutor';

    protected static ?string $pluralModelLabel = 'condutores';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Frota';

    protected static ?int $navigationSort = 82;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('nome')->required()->maxLength(150)->columnSpan(2),
            TextInput::make('cpf')->label('CPF')->mask('999.999.999-99')->unique(ignoreRecord: true),
            TextInput::make('telefone')->tel()->maxLength(20),
            Select::make('vinculo')->label('Vínculo')->options(Frota::VINCULOS_MOTORISTA)->required()->default('servidor'),
            TextInput::make('cnh_numero')->label('Nº da CNH')->maxLength(20),
            Select::make('cnh_categoria')->label('Categoria')->options(array_combine(Frota::CATEGORIAS_CNH, Frota::CATEGORIAS_CNH))
                ->helperText('Transporte escolar e de passageiros exige categoria D.'),
            DatePicker::make('cnh_validade')->label('CNH válida até'),
            DatePicker::make('curso_escolar_validade')->label('Curso de transporte escolar válido até')
                ->helperText('Obrigatório para quem conduz rota escolar (CTB, art. 138).'),
            Toggle::make('ativo')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('telefone'),
                TextColumn::make('vinculo')->label('Vínculo')->formatStateUsing(fn ($state) => Frota::VINCULOS_MOTORISTA[$state] ?? $state),
                TextColumn::make('cnh_categoria')->label('Cat.'),
                TextColumn::make('cnh_validade')->label('CNH até')->date('d/m/Y'),
                TextColumn::make('curso_escolar_validade')->label('Curso escolar até')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('pendencias')->label('Situação')->badge()
                    ->state(fn (Motorista $record) => $record->pendencias() ? implode(' · ', $record->pendencias()) : 'Regular')
                    ->color(fn ($state) => $state === 'Regular' ? 'success' : 'danger'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('nome');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMotoristas::route('/')];
    }
}
