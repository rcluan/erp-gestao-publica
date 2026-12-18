<?php

namespace Modules\AssistenciaSocial\Filament\Resources\TiposBeneficio;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\AssistenciaSocial\Filament\Resources\TiposBeneficio\Pages\ManageTiposBeneficio;
use Modules\AssistenciaSocial\Models\TipoBeneficio;
use Modules\AssistenciaSocial\Support\Beneficios;
use UnitEnum;

/** Tipos de benefício eventual instituídos pela lei municipal, com valor máximo e limite por família. */
class TipoBeneficioResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social.beneficios';

    protected static string $permissaoGerenciar = 'social.cadastros.gerenciar';

    protected static ?string $model = TipoBeneficio::class;

    protected static ?string $slug = 'social/tipos-beneficio';

    protected static ?string $modelLabel = 'tipo de benefício eventual';

    protected static ?string $pluralModelLabel = 'tipos de benefício eventual';

    protected static ?string $navigationLabel = 'Tipos de benefício';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 92;

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('nome')->required()->maxLength(120)->unique(ignoreRecord: true)->columnSpan(2)->placeholder('Ex.: Cesta básica'),
            Select::make('modalidade')->options(Beneficios::MODALIDADES)->required(),
            Select::make('forma')->label('Forma de concessão')->options(Beneficios::FORMAS)->required()->columnSpan(2)->live(),
            TextInput::make('base_legal')->label('Base legal')->maxLength(200)->placeholder('Ex.: Lei Municipal nº 1.234/2019, art. 5º'),
            TextInput::make('valor_maximo')->label('Valor máximo')->numeric()->minValue(0)->step(0.01)->prefix('R$')
                ->helperText('Deixe em branco se a lei não fixa teto.'),
            TextInput::make('limite_por_familia')->label('Limite por família')->numeric()->minValue(1)->maxValue(99)
                ->helperText('Quantas concessões por família no período. Em branco = sem limite.'),
            TextInput::make('periodo_meses')->label('Período do limite (meses)')->numeric()->required()->minValue(1)->maxValue(120)->default(12),
            Textarea::make('documentos_exigidos')->label('Documentos exigidos')->rows(2)->columnSpan(2),
            Toggle::make('ativo')->label('Em vigor')->default(true)->inline(false)
                ->helperText('Desative em vez de excluir: o histórico das concessões é mantido.'),
            Textarea::make('descricao')->label('Descrição / critérios de acesso')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->searchable()->description(fn (TipoBeneficio $record) => $record->base_legal),
                TextColumn::make('modalidade')->badge()->formatStateUsing(fn ($state) => Beneficios::MODALIDADES[$state] ?? $state),
                TextColumn::make('forma')->label('Forma')->formatStateUsing(fn ($state) => strtok(Beneficios::FORMAS[$state] ?? $state, ' (')),
                TextColumn::make('valor_maximo')->label('Valor máximo')->money('BRL')->placeholder('Sem teto'),
                TextColumn::make('limite_por_familia')->label('Limite por família')->placeholder('Sem limite')
                    ->formatStateUsing(fn ($state, TipoBeneficio $record) => "{$state} a cada {$record->periodo_meses} meses"),
                IconColumn::make('ativo')->label('Em vigor')->boolean(),
            ])
            ->filters([TernaryFilter::make('ativo')->label('Em vigor')])
            ->recordActions([EditAction::make()->modalWidth('3xl')])
            ->defaultSort('nome');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTiposBeneficio::route('/')];
    }
}
