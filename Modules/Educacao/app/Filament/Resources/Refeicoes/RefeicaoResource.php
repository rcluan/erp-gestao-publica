<?php

namespace Modules\Educacao\Filament\Resources\Refeicoes;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use Modules\Educacao\Filament\Resources\Refeicoes\Pages\ManageRefeicoes;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Refeicao;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class RefeicaoResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao.alimentacao';

    protected static string $permissaoGerenciar = 'edu.alimentacao.registrar';

    protected static ?string $model = Refeicao::class;

    protected static ?string $modelLabel = 'registro de refeições';

    protected static ?string $pluralModelLabel = 'refeições servidas';

    protected static ?string $slug = 'refeicoes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Alimentação';

    protected static ?int $navigationSort = 82;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('escola_id', Escola::visiveisPara(auth()->user())->select('id'));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('escola_id')->label('Escola')->required()->options(fn () => Locais::opcoes(false))
                ->default(fn () => count($o = Locais::opcoes(false)) === 1 ? array_key_first($o) : null),
            DatePicker::make('data')->required()->default(now())->maxDate(now()),
            Select::make('refeicao')->label('Refeição')->options(Edu::REFEICOES)->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('escola_id', $get('escola_id'))->where('data', $get('data')))
                ->validationMessages(['unique' => 'Já existe registro desta refeição nesta escola e data.']),
            TextInput::make('quantidade')->label('Refeições servidas')->numeric()->minValue(0)->required(),
            TextInput::make('observacao')->label('Observação')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('escola'))
            ->columns([
                TextColumn::make('data')->date('d/m/Y')->sortable(),
                TextColumn::make('escola.nome')->label('Escola')->searchable(),
                TextColumn::make('refeicao')->label('Refeição')->formatStateUsing(fn ($state) => Edu::REFEICOES[$state] ?? $state),
                TextColumn::make('quantidade')->label('Servidas')->numeric(),
                TextColumn::make('observacao')->label('Observação')->limit(40)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('escola_id')->label('Escola')->options(fn () => Locais::opcoes(false)),
                SelectFilter::make('refeicao')->options(Edu::REFEICOES),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('data', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageRefeicoes::route('/')];
    }
}
