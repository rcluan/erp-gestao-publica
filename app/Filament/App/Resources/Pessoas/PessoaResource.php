<?php

namespace App\Filament\App\Resources\Pessoas;

use App\Filament\App\Resources\Pessoas\Pages\CreatePessoa;
use App\Filament\App\Resources\Pessoas\Pages\EditPessoa;
use App\Filament\App\Resources\Pessoas\Pages\ListPessoas;
use App\Filament\App\Resources\Pessoas\Schemas\PessoaForm;
use App\Filament\App\Resources\Pessoas\Tables\PessoasTable;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PessoaResource extends Resource
{
    use RotuloEmPortugues;

    protected static ?string $model = Pessoa::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string|UnitEnum|null $navigationGroup = 'Cadastro Único';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return PessoaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PessoasTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['nome', 'nome_social', 'cpf', 'nis'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter(['CPF' => $record->cpf, 'NIS' => $record->nis]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPessoas::route('/'),
            'create' => CreatePessoa::route('/create'),
            'edit' => EditPessoa::route('/{record}/edit'),
        ];
    }
}
