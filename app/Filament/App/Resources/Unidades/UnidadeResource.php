<?php

namespace App\Filament\App\Resources\Unidades;

use App\Filament\App\Resources\Unidades\Pages\CreateUnidade;
use App\Filament\App\Resources\Unidades\Pages\EditUnidade;
use App\Filament\App\Resources\Unidades\Pages\ListUnidades;
use App\Filament\App\Resources\Unidades\Schemas\UnidadeForm;
use App\Filament\App\Resources\Unidades\Tables\UnidadesTable;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Unidade;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class UnidadeResource extends Resource
{
    use RotuloEmPortugues;

    protected static ?string $model = Unidade::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $modelLabel = 'unidade';

    protected static ?string $pluralModelLabel = 'unidades organizacionais';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return UnidadeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnidadesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnidades::route('/'),
            'create' => CreateUnidade::route('/create'),
            'edit' => EditUnidade::route('/{record}/edit'),
        ];
    }
}
