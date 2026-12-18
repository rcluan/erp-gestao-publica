<?php

namespace App\Filament\App\Resources\Familias;

use App\Filament\App\Resources\Familias\Pages\CreateFamilia;
use App\Filament\App\Resources\Familias\Pages\EditFamilia;
use App\Filament\App\Resources\Familias\Pages\ListFamilias;
use App\Filament\App\Resources\Familias\RelationManagers\MembrosRelationManager;
use App\Filament\App\Resources\Familias\Schemas\FamiliaForm;
use App\Filament\App\Resources\Familias\Tables\FamiliasTable;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Familia;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FamiliaResource extends Resource
{
    use RotuloEmPortugues;

    protected static ?string $model = Familia::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'Cadastro Único';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'família';

    protected static ?string $pluralModelLabel = 'famílias';

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Familia ? $record->rotulo() : 'Família';
    }

    public static function form(Schema $schema): Schema
    {
        return FamiliaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FamiliasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [MembrosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFamilias::route('/'),
            'create' => CreateFamilia::route('/create'),
            'edit' => EditFamilia::route('/{record}/edit'),
        ];
    }
}
