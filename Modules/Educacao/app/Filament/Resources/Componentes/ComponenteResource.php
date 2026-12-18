<?php

namespace Modules\Educacao\Filament\Resources\Componentes;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Componentes\Pages\ManageComponentes;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Support\Censo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class ComponenteResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.cadastros.gerenciar';

    protected static ?string $model = Componente::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Configuração';

    protected static ?int $navigationSort = 92;

    protected static ?string $modelLabel = 'componente curricular';

    protected static ?string $pluralModelLabel = 'componentes curriculares';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('nome')->required()->maxLength(80),
            TextInput::make('sigla')->maxLength(10),
            Select::make('area')->label('Área do conhecimento')->options(Edu::AREAS),
            Select::make('disciplina_censo')->label('Disciplina no Censo Escolar')->options(Censo::DISCIPLINAS),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->sortable(),
                TextColumn::make('sigla'),
                TextColumn::make('area')->label('Área')->formatStateUsing(fn ($state) => Edu::AREAS[$state] ?? $state),
                TextColumn::make('series_count')->counts('series')->label('Séries'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome')
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return ['index' => ManageComponentes::route('/')];
    }
}
