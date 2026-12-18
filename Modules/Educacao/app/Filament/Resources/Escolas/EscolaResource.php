<?php

namespace Modules\Educacao\Filament\Resources\Escolas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Filament\Schemas\EnderecoSection;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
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
use Illuminate\Database\Eloquent\Builder;
use Modules\Educacao\Filament\Resources\Escolas\Pages\CreateEscola;
use Modules\Educacao\Filament\Resources\Escolas\Pages\EditEscola;
use Modules\Educacao\Filament\Resources\Escolas\Pages\ListEscolas;
use Modules\Educacao\Filament\Resources\Escolas\RelationManagers\GestoresRelationManager;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Support\Censo;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class EscolaResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.cadastros.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alunos.visualizar';

    protected static ?string $model = Escola::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'nome';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Escola')->columns(3)->columnSpanFull()->schema([
                TextInput::make('nome')->required()->maxLength(255)->columnSpan(2),
                TextInput::make('codigo_inep')->label('Código INEP')->length(8)->numeric()->unique(ignoreRecord: true),
                Select::make('zona')->label('Localização')->options(Edu::ZONAS)->default('urbana')->required(),
                TextInput::make('telefone')->tel()->mask('(99) 99999-9999'),
                TextInput::make('email')->label('E-mail')->email(),
                Select::make('diretor_id')->label('Diretor(a)')
                    ->options(fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id'))->searchable(),
                Toggle::make('ativo')->default(true)->inline(false),
            ]),
            Section::make('Censo Escolar')->columns(3)->columnSpanFull()->collapsible()->schema([
                Select::make('dependencia_administrativa')->label('Dependência administrativa')->options(Censo::DEPENDENCIAS)->default('municipal')->required(),
                Select::make('situacao_funcionamento')->label('Situação de funcionamento')->options(Censo::SITUACOES_FUNCIONAMENTO)->default('em_atividade')->required(),
                Select::make('localizacao_diferenciada')->label('Localização diferenciada')->options(Censo::LOCALIZACOES_DIFERENCIADAS)->default('nenhuma')->required(),
            ]),
            EnderecoSection::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $ano = AnoLetivo::corrente();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['endereco', 'diretor'])
                ->withCount(['matriculas as alunos_ativos' => fn ($m) => $m->where('situacao', 'cursando')->where('ano_letivo_id', $ano?->id)])
                ->withCount(['turmas' => fn ($t) => $t->where('ano_letivo_id', $ano?->id)]))
            ->columns([
                TextColumn::make('nome')->searchable()->sortable()->description(fn (Escola $r) => $r->codigo_inep ? "INEP {$r->codigo_inep}" : null),
                TextColumn::make('zona')->badge()->formatStateUsing(fn ($state) => Edu::ZONAS[$state] ?? $state),
                TextColumn::make('endereco.bairro')->label('Bairro'),
                TextColumn::make('turmas_count')->label('Turmas '.($ano?->ano ?? ''))->badge()->color('gray'),
                TextColumn::make('alunos_ativos')->label('Alunos '.($ano?->ano ?? ''))->badge(),
                TextColumn::make('diretor.name')->label('Diretor(a)')->toggleable(),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([SelectFilter::make('zona')->label('Localização')->options(Edu::ZONAS)])
            ->recordActions([EditAction::make()])
            ->defaultSort('nome');
    }

    public static function getRelations(): array
    {
        return [GestoresRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEscolas::route('/'),
            'create' => CreateEscola::route('/create'),
            'edit' => EditEscola::route('/{record}/edit'),
        ];
    }
}
