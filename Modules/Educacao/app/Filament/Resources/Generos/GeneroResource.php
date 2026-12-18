<?php

namespace Modules\Educacao\Filament\Resources\Generos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Generos\Pages\ManageGeneros;
use Modules\Educacao\Models\Genero;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class GeneroResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao.alimentacao';

    protected static string $permissaoGerenciar = 'edu.alimentacao.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alimentacao.registrar';

    protected static ?string $model = Genero::class;

    protected static ?string $modelLabel = 'gênero alimentício';

    protected static ?string $pluralModelLabel = 'gêneros alimentícios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Alimentação';

    protected static ?int $navigationSort = 84;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nome')->required()->maxLength(120)->unique(ignoreRecord: true),
            Select::make('unidade')->options(Edu::UNIDADES_GENERO)->required(),
            Select::make('categoria')->options(Edu::CATEGORIAS_GENERO),
            Toggle::make('perecivel')->label('Perecível')->inline(false),
            Toggle::make('ativo')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('unidade'),
                TextColumn::make('categoria')->formatStateUsing(fn ($state) => Edu::CATEGORIAS_GENERO[$state] ?? $state),
                IconColumn::make('perecivel')->label('Perecível')->boolean(),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([SelectFilter::make('categoria')->options(Edu::CATEGORIAS_GENERO)])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGeneros::route('/')];
    }
}
