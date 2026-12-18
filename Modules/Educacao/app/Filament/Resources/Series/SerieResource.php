<?php

namespace Modules\Educacao\Filament\Resources\Series;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Series\Pages\CreateSerie;
use Modules\Educacao\Filament\Resources\Series\Pages\EditSerie;
use Modules\Educacao\Filament\Resources\Series\Pages\ListSeries;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Support\Censo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class SerieResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.cadastros.gerenciar';

    protected static ?string $model = Serie::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Configuração';

    protected static ?int $navigationSort = 91;

    protected static ?string $modelLabel = 'série / etapa';

    protected static ?string $pluralModelLabel = 'séries e etapas';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(60),
                Select::make('etapa')->options(Edu::ETAPAS)->required(),
                Select::make('etapa_censo')->label('Etapa no Censo Escolar')->options(Censo::ETAPAS),
                TextInput::make('ordem')->numeric()->default(0)->helperText('Sequência na progressão'),
                TextInput::make('idade_referencia')->label('Idade de referência')->numeric(),
                Toggle::make('avaliacao_conceitual')->label('Avaliação por parecer (sem nota)')->inline(false)
                    ->helperText('Educação Infantil'),
                Toggle::make('ativo')->default(true)->inline(false),
            ]),
            Section::make('Componentes curriculares')->columnSpanFull()->schema([
                CheckboxList::make('componentes')->hiddenLabel()->relationship('componentes', 'nome')->columns(3)->bulkToggleable(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ordem')->label('#')->sortable(),
                TextColumn::make('nome')->searchable(),
                TextColumn::make('etapa')->formatStateUsing(fn ($state) => Edu::ETAPAS[$state] ?? $state)->badge()->color('gray'),
                TextColumn::make('componentes_count')->counts('componentes')->label('Componentes'),
                IconColumn::make('avaliacao_conceitual')->label('Parecer')->boolean(),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([SelectFilter::make('etapa')->options(Edu::ETAPAS)])
            ->recordActions([EditAction::make()])
            ->defaultSort('ordem')
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeries::route('/'),
            'create' => CreateSerie::route('/create'),
            'edit' => EditSerie::route('/{record}/edit'),
        ];
    }
}
