<?php

namespace Modules\Educacao\Filament\Resources\Profissionais;

use App\Filament\App\Resources\Pessoas\Schemas\PessoaForm;
use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Educacao\Filament\Resources\Profissionais\Pages\CreateProfissional;
use Modules\Educacao\Filament\Resources\Profissionais\Pages\EditProfissional;
use Modules\Educacao\Filament\Resources\Profissionais\Pages\ListProfissionais;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Profissional;
use Modules\Educacao\Support\Censo;
use UnitEnum;

/** Profissionais escolares (docentes, gestores, auxiliares, intérpretes...), declarados no Censo Escolar. */
class ProfissionalResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.cadastros.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.relatorios.visualizar';

    protected static ?string $model = Profissional::class;

    protected static ?string $slug = 'profissionais-escolares';

    protected static ?string $modelLabel = 'profissional escolar';

    protected static ?string $pluralModelLabel = 'profissionais escolares';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?int $navigationSort = 25;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pessoa (cadastro único)')->columns(2)->columnSpanFull()
                ->description('CPF, nascimento, cor/raça, naturalidade e deficiência vêm do cadastro único.')
                ->schema([
                    Select::make('pessoa_id')->label('Profissional')->required()->disabledOn('edit')
                        ->relationship('pessoa', 'nome', fn (Builder $query, string $operation) => $query
                            ->when($operation === 'create', fn ($q) => $q->whereNotIn('id', Profissional::withTrashed()->select('pessoa_id'))))
                        ->getOptionLabelFromRecordUsing(fn (Pessoa $record) => $record->nomeExibicao().($record->cpf ? " · CPF {$record->cpf}" : ''))
                        ->searchable(['nome', 'nome_social', 'cpf'])
                        ->createOptionForm(PessoaForm::cadastroRapido())
                        ->createOptionModalHeading('Cadastrar pessoa no cadastro único'),
                    Select::make('user_id')->label('Usuário do sistema (opcional)')->searchable()
                        ->relationship('usuario', 'name', fn (Builder $query, ?Profissional $record) => $query
                            ->whereNotIn('id', Profissional::whereNotNull('user_id')->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->select('user_id')))
                        ->helperText('Docentes com usuário lançam o diário das turmas atribuídas.'),
                ]),
            Section::make('Escolaridade e formação')->columns(3)->columnSpanFull()->schema([
                TextInput::make('codigo_inep')->label('ID INEP do profissional')->maxLength(12)->unique(ignoreRecord: true),
                Select::make('escolaridade')->options(Censo::ESCOLARIDADES)->live(),
                Toggle::make('ativo')->default(true)->inline(false),
                Repeater::make('formacoes')->label('Cursos superiores e pós-graduação')->relationship()->columnSpanFull()->columns(4)
                    ->visible(fn (Get $get) => $get('escolaridade') === 'superior')
                    ->defaultItems(0)->addActionLabel('Adicionar curso')
                    ->itemLabel(fn (array $state) => trim(($state['curso'] ?? '').' '.(isset($state['nivel']) ? '('.(Censo::NIVEIS_FORMACAO[$state['nivel']] ?? '').')' : '')) ?: null)
                    ->schema([
                        Select::make('nivel')->label('Nível')->options(Censo::NIVEIS_FORMACAO)->required()->default('graduacao')->live(),
                        TextInput::make('curso')->required()->maxLength(150)->columnSpan(2),
                        Toggle::make('licenciatura')->inline(false)->visible(fn (Get $get) => $get('nivel') === 'graduacao'),
                        TextInput::make('instituicao')->label('Instituição')->maxLength(150)->columnSpan(2),
                        TextInput::make('ano_conclusao')->label('Ano de conclusão')->numeric()->minValue(1950)->maxValue(now()->year),
                        TextInput::make('codigo_curso')->label('Código do curso (INEP)')->maxLength(20),
                        TextInput::make('codigo_ies')->label('Código da IES (INEP)')->maxLength(12),
                    ]),
                CheckboxList::make('formacao_continuada')->label('Formação continuada (mínimo de 80 horas)')
                    ->options(Censo::FORMACOES_CONTINUADAS)->columns(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $ano = AnoLetivo::corrente();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'usuario'])
                ->withCount(['turmas' => fn ($q) => $q->whereHas('turma', fn ($t) => $t->where('ano_letivo_id', $ano?->id))]))
            ->columns([
                TextColumn::make('pessoa.nome')->label('Nome')->searchable()->sortable()
                    ->description(fn (Profissional $record) => $record->pessoa?->cpf ? "CPF {$record->pessoa->cpf}" : 'Sem CPF'),
                TextColumn::make('escolaridade')->formatStateUsing(fn ($state) => Censo::ESCOLARIDADES[$state] ?? $state)->placeholder('Não informada'),
                TextColumn::make('turmas_count')->label('Turmas '.($ano?->ano ?? ''))->badge()->color('gray'),
                TextColumn::make('usuario.email')->label('Usuário')->placeholder('Sem acesso'),
                TextColumn::make('codigo_inep')->label('ID INEP')->placeholder('—')->toggleable(),
                IconColumn::make('ativo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('escolaridade')->options(Censo::ESCOLARIDADES),
                TernaryFilter::make('user_id')->label('Com acesso ao sistema')->nullable(),
                TernaryFilter::make('ativo')->default(true),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('pessoa.nome');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProfissionais::route('/'),
            'create' => CreateProfissional::route('/create'),
            'edit' => EditProfissional::route('/{record}/edit'),
        ];
    }
}
