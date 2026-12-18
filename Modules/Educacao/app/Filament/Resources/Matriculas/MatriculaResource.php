<?php

namespace Modules\Educacao\Filament\Resources\Matriculas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Support\Modulos\Modulos;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;
use Modules\Educacao\Filament\Resources\Matriculas\Pages\CreateMatricula;
use Modules\Educacao\Filament\Resources\Matriculas\Pages\ListMatriculas;
use Modules\Educacao\Filament\Resources\Matriculas\Pages\ViewMatricula;
use Modules\Educacao\Filament\Support\MatriculaCampos;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Support\Edu;
use UnitEnum;

class MatriculaResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.matriculas.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alunos.visualizar';

    protected static ?string $model = Matricula::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'codigo';

    protected static ?string $modelLabel = 'matrícula';

    protected static ?string $pluralModelLabel = 'matrículas';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Nova matrícula')->columns(2)->columnSpanFull()->schema([
                Select::make('aluno_id')->label('Aluno')->required()->searchable()->columnSpanFull()
                    ->getSearchResultsUsing(fn (string $search) => Aluno::with('pessoa')->buscar($search)->limit(30)->get()
                        ->mapWithKeys(fn (Aluno $a) => [$a->id => $a->nome().($a->pessoa->data_nascimento ? ' · '.$a->pessoa->data_nascimento->format('d/m/Y') : '')]))
                    ->getOptionLabelUsing(fn ($value) => Aluno::find($value)?->nome())
                    ->default(fn () => request()->integer('aluno') ?: null)
                    ->helperText('Busque por nome, CPF, NIS ou ID INEP. Aluno novo? Cadastre primeiro em Alunos.'),
                ...MatriculaCampos::camposNovaMatricula(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(4)->components([
            TextEntry::make('codigo')->label('Matrícula'),
            TextEntry::make('aluno.pessoa.nome')->label('Aluno')->formatStateUsing(fn ($state, Matricula $r) => $r->aluno->nome())
                ->url(fn (Matricula $r) => AlunoResource::getUrl('view', ['record' => $r->aluno_id])),
            TextEntry::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => Edu::SITUACOES_MATRICULA[$state] ?? $state),
            TextEntry::make('anoLetivo.ano')->label('Ano letivo'),
            TextEntry::make('escola.nome')->label('Escola'),
            TextEntry::make('serie.nome')->label('Série'),
            TextEntry::make('turma.nome')->label('Turma')->placeholder('Aguardando enturmação'),
            IconEntry::make('utiliza_transporte')->label('Transporte escolar')->boolean()
                ->visible(fn () => Modulos::habilitado('educacao.transporte')),
            TextEntry::make('data_matricula')->label('Data da matrícula')->date('d/m/Y'),
            TextEntry::make('data_enturmacao')->label('Enturmação')->date('d/m/Y')->placeholder('—'),
            TextEntry::make('data_saida')->label('Saída')->date('d/m/Y')->placeholder('—'),
            TextEntry::make('motivo_saida')->label('Motivo da saída')->placeholder('—'),
            Section::make('Rendimento escolar')->columnSpanFull()->collapsible()
                ->visible(fn () => Modulos::habilitado('educacao.diario'))
                ->schema([View::make('educacao::rendimento')]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['aluno.pessoa', 'escola', 'serie', 'turma', 'anoLetivo']))
            ->columns([
                TextColumn::make('codigo')->label('Matrícula')->searchable()->sortable(),
                TextColumn::make('aluno.pessoa.nome')->label('Aluno')->searchable()
                    ->formatStateUsing(fn ($state, Matricula $r) => $r->aluno->nome()),
                TextColumn::make('escola.nome')->label('Escola')->toggleable(),
                TextColumn::make('serie.nome')->label('Série'),
                TextColumn::make('turma.nome')->label('Turma')->placeholder('Sem turma')
                    ->color(fn ($state) => $state ? null : 'warning'),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state) => Edu::SITUACOES_MATRICULA[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'cursando' => 'success', 'aprovado' => 'info', 'transferido', 'remanejado' => 'gray', default => 'danger'
                    }),
                TextColumn::make('data_matricula')->label('Data')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('ano_letivo_id')->label('Ano letivo')
                    ->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))->default(fn () => AnoLetivo::corrente()?->id),
                SelectFilter::make('escola_id')->label('Escola')->searchable()
                    ->options(fn () => Escola::visiveisPara(auth()->user())->orderBy('nome')->pluck('nome', 'id')),
                SelectFilter::make('serie_id')->label('Série')->options(fn () => Serie::orderBy('ordem')->pluck('nome', 'id')),
                SelectFilter::make('situacao')->label('Situação')->options(Edu::SITUACOES_MATRICULA)->default('cursando'),
                TernaryFilter::make('turma_id')->label('Enturmado')->nullable(),
            ])
            ->recordActions([ActionGroup::make(MatriculaCampos::acoes())])
            ->recordUrl(fn (Matricula $r) => static::getUrl('view', ['record' => $r]))
            ->defaultSort('data_matricula', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMatriculas::route('/'),
            'create' => CreateMatricula::route('/create'),
            'view' => ViewMatricula::route('/{record}'),
        ];
    }
}
