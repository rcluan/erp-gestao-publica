<?php

namespace Modules\Educacao\Filament\Resources\EstoqueMovimentos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Educacao\Filament\Resources\EstoqueMovimentos\Pages\ListEstoqueMovimentos;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\EstoqueMovimento;
use Modules\Educacao\Models\Genero;
use Modules\Educacao\Support\Edu;
use UnitEnum;

/** Movimentos de estoque (imutáveis: correções via ajuste de inventário). */
class EstoqueMovimentoResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao.alimentacao';

    protected static string $permissaoGerenciar = 'edu.alimentacao.registrar';

    protected static ?string $model = EstoqueMovimento::class;

    protected static ?string $modelLabel = 'movimento de estoque';

    protected static ?string $pluralModelLabel = 'estoque de gêneros';

    protected static ?string $navigationLabel = 'Estoque';

    protected static ?string $slug = 'estoque';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Alimentação';

    protected static ?int $navigationSort = 81;

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(fn ($query) => $query
            ->whereIn('escola_id', Escola::visiveisPara(auth()->user())->select('id'))
            ->when(Locais::podeCentral(), fn ($q) => $q->orWhereNull('escola_id')));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['escola', 'genero', 'fornecedor', 'usuario']))
            ->columns([
                TextColumn::make('data')->date('d/m/Y')->sortable(),
                TextColumn::make('local')->label('Local')->state(fn (EstoqueMovimento $record) => $record->local()),
                TextColumn::make('genero.nome')->label('Gênero')->searchable(),
                TextColumn::make('tipo')->badge()->formatStateUsing(fn ($state) => Edu::TIPOS_MOVIMENTO[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'entrada' => 'success', 'perda' => 'danger', 'transferencia' => 'info', default => 'gray'
                    }),
                TextColumn::make('quantidade')->label('Qtd.')
                    ->formatStateUsing(fn ($state, EstoqueMovimento $record) => ($state > 0 ? '+' : '').rtrim(rtrim(number_format((float) $state, 3, ',', '.'), '0'), ',').' '.$record->genero->unidade)
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('valor_total')->label('Valor')->money('BRL')->placeholder('—'),
                TextColumn::make('fonte')->formatStateUsing(fn ($state) => Edu::FONTES_RECURSO[$state] ?? $state)->placeholder('—')->toggleable(),
                TextColumn::make('fornecedor.nome')->label('Fornecedor')->placeholder('—')->toggleable(),
                TextColumn::make('documento')->label('Doc.')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('usuario.name')->label('Registrado por')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('local')->label('Local')->options(fn () => Locais::opcoes())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? (Locais::escolaId($data['value']) ? $query->where('escola_id', Locais::escolaId($data['value'])) : $query->whereNull('escola_id'))
                        : $query),
                SelectFilter::make('genero_id')->label('Gênero')->options(fn () => Genero::orderBy('nome')->pluck('nome', 'id'))->searchable(),
                SelectFilter::make('tipo')->options(Edu::TIPOS_MOVIMENTO),
                Filter::make('periodo')->schema([DatePicker::make('de'), DatePicker::make('ate')->label('Até')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('data', '>=', $d))
                        ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('data', '<=', $d))),
            ])
            ->defaultSort('data', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListEstoqueMovimentos::route('/')];
    }
}
