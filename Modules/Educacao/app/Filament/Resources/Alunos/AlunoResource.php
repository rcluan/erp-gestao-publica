<?php

namespace Modules\Educacao\Filament\Resources\Alunos;

use App\Filament\App\Resources\Pessoas\Schemas\PessoaForm;
use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Educacao\Filament\Resources\Alunos\Pages\CreateAluno;
use Modules\Educacao\Filament\Resources\Alunos\Pages\EditAluno;
use Modules\Educacao\Filament\Resources\Alunos\Pages\ListAlunos;
use Modules\Educacao\Filament\Resources\Alunos\Pages\ViewAluno;
use Modules\Educacao\Filament\Resources\Alunos\RelationManagers\MatriculasRelationManager;
use Modules\Educacao\Models\Aluno;
use UnitEnum;

/**
 * Alunos da rede. Consulta é de toda a rede (evita cadastro duplicado na troca de escola);
 * dados pessoais vêm do cadastro único (Pessoa).
 */
class AlunoResource extends Resource
{
    use RecursoDeModulo;
    use RotuloEmPortugues;

    protected static string $modulo = 'educacao';

    protected static string $permissaoGerenciar = 'edu.matriculas.gerenciar';

    protected static ?string $permissaoVisualizar = 'edu.alunos.visualizar';

    protected static ?string $model = Aluno::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?int $navigationSort = 30;

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Aluno ? $record->nome() : 'Aluno';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['pessoa.nome', 'pessoa.nome_social', 'pessoa.cpf', 'codigo_inep'];
    }

    /** Busca global unificada: nome, nome social, CPF (com ou sem máscara), NIS, INEP ou nº de matrícula. */
    public static function getGlobalSearchResults(string $search): Collection
    {
        if (mb_strlen(trim($search)) < 3) {
            return collect();
        }

        return static::getGlobalSearchEloquentQuery()
            ->with(['pessoa', 'matriculaAtual.escola', 'matriculaAtual.turma'])
            ->buscar($search)->limit(static::getGlobalSearchResultsLimit())->get()
            ->map(fn (Aluno $a) => new GlobalSearchResult(
                title: $a->nome(),
                url: static::getUrl('view', ['record' => $a]),
                details: array_filter([
                    'Nascimento' => $a->pessoa->data_nascimento?->format('d/m/Y'),
                    'Escola' => $a->matriculaAtual?->escola?->nome,
                    'Turma' => $a->matriculaAtual?->turma?->nome,
                    'Situação' => $a->matriculaAtual?->situacaoNome(),
                ]),
            ));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Pessoa (cadastro único)')->columnSpanFull()
                ->description('Busque a pessoa já cadastrada no município. Só cadastre uma nova se não encontrar.')
                ->schema([
                    Select::make('pessoa_id')->label('Aluno(a)')->required()->disabledOn('edit')
                        ->relationship('pessoa', 'nome', fn (Builder $query, string $operation) => $query
                            ->when($operation === 'create', fn ($q) => $q->whereNotIn('id', Aluno::withTrashed()->select('pessoa_id'))))
                        ->getOptionLabelFromRecordUsing(fn (Pessoa $record) => $record->nomeExibicao()
                            .($record->data_nascimento ? ' · '.$record->data_nascimento->format('d/m/Y') : '')
                            .($record->cpf ? " · CPF {$record->cpf}" : ''))
                        ->searchable(['nome', 'nome_social', 'cpf', 'nis'])
                        ->createOptionForm(PessoaForm::cadastroRapido())
                        ->createOptionModalHeading('Cadastrar pessoa no cadastro único')
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get) {
                            // Sugere o responsável familiar como responsável pelo aluno
                            $pessoa = $state ? Pessoa::with('familia')->find($state) : null;
                            $resp = $pessoa?->familia?->responsavel_id;
                            if ($resp && $resp !== $pessoa->id && blank($get('responsavel_id'))) {
                                $set('responsavel_id', $resp);
                                $set('responsavel_parentesco', 'Responsável familiar');
                            }
                        }),
                ]),

            Section::make('Responsável legal')->columns(2)->columnSpanFull()->schema([
                Select::make('responsavel_id')->label('Responsável')
                    ->relationship('responsavel', 'nome')->searchable(['nome', 'cpf'])
                    ->createOptionForm(PessoaForm::cadastroRapido()),
                TextInput::make('responsavel_parentesco')->label('Parentesco')->placeholder('Mãe, pai, avó...'),
            ]),

            // Deficiência é dado da pessoa (cadastro único); na edição, ajusta-se aqui mesmo
            Section::make('Deficiência, TEA e altas habilidades')->columns(3)->columnSpanFull()->visibleOn('edit')
                ->relationship('pessoa')->schema([
                    Toggle::make('possui_deficiencia')->label('Possui')->inline(false)->live(),
                    CheckboxList::make('deficiencias')->label('Tipos')->options(Pessoa::DEFICIENCIAS)->columns(3)->columnSpan(2)
                        ->visible(fn (Get $get) => (bool) $get('possui_deficiencia')),
                ]),

            Section::make('Informações escolares')->columns(3)->columnSpanFull()->schema([
                TextInput::make('codigo_inep')->label('ID INEP do aluno')->maxLength(12)->unique(ignoreRecord: true),
                Toggle::make('beneficiario_bolsa_familia')->label('Beneficiário do Bolsa Família')->inline(false),
                Toggle::make('necessita_atendimento_especializado')->label('Atendimento educacional especializado (AEE)')->inline(false)->live(),
                Textarea::make('restricoes_alimentares')->label('Restrições alimentares / alergias')->columnSpanFull()
                    ->helperText('Visível para a alimentação escolar.'),
                Textarea::make('observacoes')->label('Observações')->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Dados pessoais')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('pessoa.nome')->label('Nome civil'),
                TextEntry::make('pessoa.nome_social')->label('Nome social')->placeholder('—'),
                TextEntry::make('pessoa.data_nascimento')->label('Nascimento')->date('d/m/Y')
                    ->suffix(fn (Aluno $r) => $r->pessoa->idade() !== null ? " ({$r->pessoa->idade()} anos)" : ''),
                TextEntry::make('pessoa.cpf')->label('CPF')->placeholder('—'),
                TextEntry::make('pessoa.nis')->label('NIS')->placeholder('—'),
                TextEntry::make('codigo_inep')->label('ID INEP')->placeholder('—'),
                TextEntry::make('pessoa.nome_mae')->label('Mãe')->placeholder('—'),
                TextEntry::make('responsavel.nome')->label('Responsável')->placeholder('—')
                    ->suffix(fn (Aluno $r) => $r->responsavel_parentesco ? " ({$r->responsavel_parentesco})" : ''),
                TextEntry::make('responsavel.telefone')->label('Telefone do responsável')->placeholder('—'),
                TextEntry::make('pessoa.endereco')->label('Endereço')->columnSpanFull()
                    ->formatStateUsing(fn ($state) => $state?->resumo())->placeholder('—'),
            ]),
            Section::make('Situação atual')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('matriculaAtual.escola.nome')->label('Escola')->placeholder('Sem matrícula ativa'),
                TextEntry::make('matriculaAtual.serie.nome')->label('Série')->placeholder('—'),
                TextEntry::make('matriculaAtual.turma.nome')->label('Turma')->placeholder('Aguardando enturmação'),
                TextEntry::make('matriculaAtual.codigo')->label('Matrícula')->placeholder('—'),
                IconEntry::make('beneficiario_bolsa_familia')->label('Bolsa Família')->boolean(),
                IconEntry::make('necessita_atendimento_especializado')->label('AEE')->boolean(),
                TextEntry::make('pessoa.deficiencias')->label('Deficiência / TEA / AH')->placeholder('—')
                    ->formatStateUsing(fn ($state) => Pessoa::DEFICIENCIAS[$state] ?? $state)->listWithLineBreaks(),
                TextEntry::make('restricoes_alimentares')->label('Restrições alimentares')->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'matriculaAtual.escola', 'matriculaAtual.turma']))
            ->searchable()
            ->columns([
                TextColumn::make('pessoa.nome')->label('Aluno')->sortable()
                    ->formatStateUsing(fn ($state, Aluno $r) => $r->nome())
                    ->description(fn (Aluno $r) => $r->pessoa->cpf ? "CPF {$r->pessoa->cpf}" : null),
                TextColumn::make('pessoa.data_nascimento')->label('Nascimento')->date('d/m/Y'),
                TextColumn::make('matriculaAtual.escola.nome')->label('Escola atual')->placeholder('Sem matrícula ativa'),
                TextColumn::make('matriculaAtual.turma.nome')->label('Turma')->placeholder('—'),
                TextColumn::make('codigo_inep')->label('ID INEP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('ativos')->label('Com matrícula ativa')
                    ->queries(true: fn ($query) => $query->has('matriculaAtual'), false: fn ($query) => $query->doesntHave('matriculaAtual')),
                TernaryFilter::make('necessita_atendimento_especializado')->label('AEE'),
                TernaryFilter::make('beneficiario_bolsa_familia')->label('Bolsa Família'),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    /** Busca da tabela: nome, CPF, NIS, INEP ou código de matrícula. */
    public static function aplicarBusca(Builder $query, string $termo): Builder
    {
        return $query->buscar($termo);
    }

    public static function getRelations(): array
    {
        return [MatriculasRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlunos::route('/'),
            'create' => CreateAluno::route('/create'),
            'view' => ViewAluno::route('/{record}'),
            'edit' => EditAluno::route('/{record}/edit'),
        ];
    }
}
