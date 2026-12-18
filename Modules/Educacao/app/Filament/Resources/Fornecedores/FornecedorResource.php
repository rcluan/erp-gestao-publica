<?php

namespace Modules\Educacao\Filament\Resources\Fornecedores;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Fornecedores\Pages\ManageFornecedores;
use Modules\Educacao\Models\Fornecedor;
use UnitEnum;

class FornecedorResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao.alimentacao';

    protected static string $permissaoGerenciar = 'edu.alimentacao.gerenciar';

    protected static ?string $model = Fornecedor::class;

    protected static ?string $modelLabel = 'fornecedor';

    protected static ?string $pluralModelLabel = 'fornecedores';

    protected static ?string $slug = 'fornecedores';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Alimentação';

    protected static ?int $navigationSort = 85;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nome')->required()->maxLength(150)->columnSpanFull(),
            TextInput::make('documento')->label('CPF / CNPJ')->maxLength(18)->unique(ignoreRecord: true),
            TextInput::make('telefone')->tel()->maxLength(20),
            Toggle::make('agricultura_familiar')->label('Agricultura familiar / empreendedor familiar rural')->live()->inline(false),
            TextInput::make('caf')->label('Nº do CAF (Cadastro da Agricultura Familiar)')->maxLength(40)
                ->visible(fn ($get) => $get('agricultura_familiar'))->required(fn ($get) => $get('agricultura_familiar')),
            Toggle::make('ativo')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('documento')->label('CPF / CNPJ')->searchable(),
                IconColumn::make('agricultura_familiar')->label('Agric. familiar')->boolean(),
                TextColumn::make('caf')->label('CAF')->placeholder('—'),
                TextColumn::make('telefone'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([TernaryFilter::make('agricultura_familiar')->label('Agricultura familiar')])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome');
    }

    public static function getPages(): array
    {
        return ['index' => ManageFornecedores::route('/')];
    }
}
