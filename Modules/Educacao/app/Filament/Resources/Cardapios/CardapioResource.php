<?php

namespace Modules\Educacao\Filament\Resources\Cardapios;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\Cardapios\Pages\CreateCardapio;
use Modules\Educacao\Filament\Resources\Cardapios\Pages\EditCardapio;
use Modules\Educacao\Filament\Resources\Cardapios\Pages\ListCardapios;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class CardapioResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao.alimentacao';

    protected static string $permissaoGerenciar = 'edu.alimentacao.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alimentacao.registrar';

    protected static ?string $model = Cardapio::class;

    protected static ?string $modelLabel = 'cardápio';

    protected static ?string $pluralModelLabel = 'cardápios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Alimentação';

    protected static ?int $navigationSort = 80;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(150)->columnSpan(2)->placeholder('Ex.: Cardápio — março, semana 1'),
                TextInput::make('publico')->label('Público')->maxLength(120)->columnSpan(2)->placeholder('Ex.: Ensino fundamental (parcial)'),
                DatePicker::make('inicio')->label('Vigência: início')->required(),
                DatePicker::make('fim')->label('Vigência: fim')->required()->afterOrEqual('inicio'),
                Select::make('nutricionista_id')->label('Nutricionista responsável técnico(a)')->columnSpan(2)
                    ->options(fn () => User::permission('edu.alimentacao.gerenciar')->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id()),
                Textarea::make('observacoes')->label('Observações (substituições, restrições, alergênicos)')->columnSpanFull(),
            ]),
            Section::make('Preparações')->columnSpanFull()->schema([
                Repeater::make('itens')->relationship()->hiddenLabel()->columns(4)->defaultItems(0)
                    ->orderColumn(false)->addActionLabel('Adicionar preparação')
                    ->schema([
                        Select::make('dia_semana')->label('Dia')->options(Edu::DIAS_SEMANA)->required(),
                        Select::make('refeicao')->label('Refeição')->options(Edu::REFEICOES)->required(),
                        TextInput::make('preparacao')->label('Preparação')->required()->columnSpan(2),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('nutricionista')->withCount('itens'))
            ->columns([
                TextColumn::make('nome')->searchable(),
                TextColumn::make('publico')->label('Público')->placeholder('—'),
                TextColumn::make('inicio')->label('Início')->date('d/m/Y')->sortable(),
                TextColumn::make('fim')->label('Fim')->date('d/m/Y'),
                TextColumn::make('nutricionista.name')->label('Nutricionista')->placeholder('—'),
                TextColumn::make('itens_count')->label('Preparações'),
            ])
            ->recordActions([
                Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedPrinter)->color('gray')
                    ->url(fn (Cardapio $record) => route('educacao.documento', ['tipo' => 'cardapio', 'id' => $record->id]), shouldOpenInNewTab: true),
                ReplicateAction::make()->label('Duplicar')
                    ->visible(fn () => auth()->user()->can('edu.alimentacao.gerenciar'))
                    ->excludeAttributes(['itens_count'])
                    ->beforeReplicaSaved(fn (Cardapio $replica) => $replica->nome .= ' (cópia)')
                    ->after(fn (Cardapio $replica, Cardapio $record) => $replica->itens()->createMany($record->itens->map->only(['dia_semana', 'refeicao', 'preparacao'])->all())),
                EditAction::make(),
            ])
            ->defaultSort('inicio', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCardapios::route('/'),
            'create' => CreateCardapio::route('/create'),
            'edit' => EditCardapio::route('/{record}/edit'),
        ];
    }
}
