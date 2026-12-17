<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Territorios;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Unidade;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\AssistenciaSocial\Filament\Resources\Territorios\Pages\ManageTerritorios;
use Modules\AssistenciaSocial\Models\Territorio;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Território de abrangência de cada CRAS/CREAS — sugere a unidade de referência ao abrir prontuário. */
class TerritorioResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.cadastros.gerenciar';

    protected static ?string $model = Territorio::class;

    protected static ?string $slug = 'social/territorios';

    protected static ?string $modelLabel = 'território';

    protected static ?string $pluralModelLabel = 'territórios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 90;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('unidade_id')->label('Unidade')->required()
                ->options(fn () => Unidade::whereIn('tipo', Suas::TIPOS_UNIDADE)->orderBy('nome')->pluck('nome', 'id')),
            TextInput::make('nome')->required()->maxLength(120)->placeholder('Ex.: Território Norte'),
            Select::make('zona')->options(['urbana' => 'Urbana', 'rural' => 'Rural']),
            TagsInput::make('localidades')->label('Bairros / localidades')->columnSpanFull()
                ->helperText('Digite o nome do bairro, sítio ou distrito e tecle Enter. O endereço da família é comparado com esta lista.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('unidade'))
            ->columns([
                TextColumn::make('unidade.nome')->label('Unidade')->sortable(),
                TextColumn::make('nome')->searchable(),
                TextColumn::make('zona')->formatStateUsing(fn ($state) => ucfirst($state))->placeholder('—'),
                TextColumn::make('localidades')->label('Bairros / localidades')->badge()->limitList(6)->expandableLimitedList(),
            ])
            ->filters([SelectFilter::make('unidade_id')->label('Unidade')->relationship('unidade', 'nome', fn ($query) => $query->whereIn('tipo', Suas::TIPOS_UNIDADE))])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTerritorios::route('/')];
    }
}
