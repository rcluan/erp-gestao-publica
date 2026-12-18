<?php

namespace Modules\Educacao\Filament\Resources\AnosLetivos;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Educacao\Filament\Resources\AnosLetivos\Pages\CreateAnoLetivo;
use Modules\Educacao\Filament\Resources\AnosLetivos\Pages\EditAnoLetivo;
use Modules\Educacao\Filament\Resources\AnosLetivos\Pages\ListAnosLetivos;
use Modules\Educacao\Filament\Resources\AnosLetivos\RelationManagers\PeriodosRelationManager;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class AnoLetivoResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.cadastros.gerenciar';

    protected static ?string $model = AnoLetivo::class;

    protected static ?string $slug = 'anos-letivos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Educação · Configuração';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'ano letivo';

    protected static ?string $pluralModelLabel = 'anos letivos';

    protected static ?string $recordTitleAttribute = 'ano';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextInput::make('ano')->required()->numeric()->minValue(2000)->maxValue(2100)
                    ->default(now()->year + (now()->month >= 10 ? 1 : 0))->unique(ignoreRecord: true),
                DatePicker::make('inicio')->label('Início')->required(),
                DatePicker::make('fim')->required()->after('inicio'),
                Select::make('situacao')->label('Situação')->default('aberto')->required()
                    ->options(fn (?AnoLetivo $record) => $record?->situacao === 'encerrado' ? Edu::SITUACOES_ANO : collect(Edu::SITUACOES_ANO)->except('encerrado')->all())
                    ->disabled(fn (?AnoLetivo $record) => $record?->situacao === 'encerrado')
                    ->helperText('Para encerrar, use a ação "Encerrar ano letivo".'),
                Select::make('tipo_periodo')->label('Divisão do ano')->options(Edu::TIPOS_PERIODO)->default('bimestral')->required()
                    ->disabledOn('edit')->helperText(fn (string $operation) => $operation === 'create' ? 'Os períodos são gerados automaticamente; ajuste as datas depois.' : null),
                TextInput::make('media_aprovacao')->label('Média para aprovação')->numeric()->minValue(0)->maxValue(10)->default(6)->required(),
                TextInput::make('frequencia_minima')->label('Frequência mínima (%)')->numeric()->minValue(0)->maxValue(100)->default(75)->required(),
                TextInput::make('dias_letivos')->label('Dias letivos')->numeric()->default(200)->required(),
            ]),
            Section::make('Censo Escolar')->columns(4)->columnSpanFull()->collapsible()->schema([
                DatePicker::make('censo_data_referencia')->label('Data de referência do Censo')
                    ->helperText('Vazio = última quarta-feira de maio. Conta as matrículas ativas nessa data.'),
            ]),
            Section::make('Alimentação escolar (PNAE)')->columns(4)->columnSpanFull()->collapsible()->schema([
                TextInput::make('pnae_valor_repassado')->label('Valor repassado pelo FNDE no exercício (R$)')->numeric()->minValue(0)->columnSpan(2),
                TextInput::make('pnae_meta_agricultura_familiar')->label('Mínimo para agricultura familiar (%)')->numeric()->minValue(0)->maxValue(100)->default(45)->required()
                    ->helperText('45% desde 2026 (Lei 15.226/2025).'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ano')->sortable(),
                TextColumn::make('inicio')->label('Início')->date('d/m/Y'),
                TextColumn::make('fim')->date('d/m/Y'),
                TextColumn::make('tipo_periodo')->label('Divisão')->formatStateUsing(fn ($state) => Edu::TIPOS_PERIODO[$state] ?? $state),
                TextColumn::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => Edu::SITUACOES_ANO[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'aberto' => 'success', 'encerrado' => 'gray', default => 'warning'
                    }),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('ano', 'desc');
    }

    public static function getRelations(): array
    {
        return [PeriodosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnosLetivos::route('/'),
            'create' => CreateAnoLetivo::route('/create'),
            'edit' => EditAnoLetivo::route('/{record}/edit'),
        ];
    }
}
