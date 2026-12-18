<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Prontuarios;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\User;
use App\Support\Modulos\Modulos;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages\CreateProntuario;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages\EditProntuario;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages\ListProntuarios;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages\ViewProntuario;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\AcessosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\AcompanhamentosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\AtendimentosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\BeneficiosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\EncaminhamentosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\MedidasRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\MembrosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\ScfvRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\ViolacoesRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\RelationManagers\VisitasRelationManager;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Territorio;
use Modules\AssistenciaSocial\Support\Suas;
use Modules\Educacao\Models\Aluno;
use UnitEnum;

/**
 * Prontuário SUAS (modelo MDS). Dado sensível: só a equipe técnica lê, restrito às unidades do usuário,
 * e toda abertura/impressão fica registrada (soc_acessos_prontuario).
 */
class ProntuarioResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.prontuario.gerenciar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Prontuario::class;

    protected static ?string $slug = 'social/prontuarios';

    protected static ?string $modelLabel = 'prontuário';

    protected static ?string $pluralModelLabel = 'prontuários SUAS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'numero';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Identificação')->columns(3)->columnSpanFull()->schema([
                Select::make('familia_id')->label('Família')->required()->searchable()->columnSpan(2)
                    ->disabledOn('edit')->live()->default(fn () => request()->integer('familia') ?: null)
                    ->getSearchResultsUsing(fn (string $search) => Familia::with('responsavel')->buscar($search)
                        ->whereNotIn('id', Prontuario::select('familia_id'))->limit(30)->get()
                        ->mapWithKeys(fn (Familia $f) => [$f->id => $f->rotulo()])->all())
                    ->getOptionLabelUsing(fn ($value) => Familia::with('responsavel')->find($value)?->rotulo())
                    ->afterStateUpdated(function ($state, $set) {
                        $unidade = Territorio::unidadeDaLocalidade(Familia::with('endereco')->find($state)?->endereco?->bairro);
                        if ($unidade && Suas::unidades()->whereKey($unidade)->exists()) {
                            $set('unidade_id', $unidade);
                        }
                    })
                    ->helperText('Famílias que já têm prontuário não aparecem. A unidade de referência é sugerida pelo bairro (territórios).'),
                DatePicker::make('aberto_em')->label('Aberto em')->required()->default(today())->disabledOn('edit'),
                Select::make('unidade_id')->label('Unidade de referência')->required()
                    ->options(fn () => Suas::unidades()->pluck('nome', 'id'))->default(fn () => Suas::unidadePadrao()),
                Select::make('tecnico_id')->label('Técnico(a) de referência')->searchable()
                    ->options(fn () => User::where('ativo', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id()),
                Select::make('forma_ingresso')->label('Forma de acesso à unidade')->options(Suas::FORMAS_INGRESSO)->required()->default('demanda_espontanea'),
            ]),
            Section::make('Condições habitacionais')->columns(4)->columnSpanFull()->collapsible()->schema([
                Select::make('moradia.tipo')->label('Domicílio')->options(Suas::MORADIA['tipo']),
                Select::make('moradia.material')->label('Material das paredes')->options(Suas::MORADIA['material']),
                TextInput::make('moradia.comodos')->label('Cômodos')->numeric()->minValue(1)->maxValue(30),
                Select::make('moradia.esgoto')->label('Esgotamento sanitário')->options(Suas::MORADIA['esgoto']),
                Toggle::make('moradia.agua_canalizada')->label('Água canalizada'),
                Toggle::make('moradia.energia')->label('Energia elétrica'),
                Toggle::make('moradia.coleta_lixo')->label('Coleta de lixo'),
                Toggle::make('moradia.acessivel')->label('Acessível a pessoa com deficiência'),
                Toggle::make('moradia.area_risco')->label('Área de risco (alagamento, deslizamento)'),
            ]),
            Section::make('Vulnerabilidades e riscos identificados')->columnSpanFull()->collapsible()->schema([
                CheckboxList::make('vulnerabilidades')->hiddenLabel()->options(Suas::VULNERABILIDADES)->columns(2),
            ]),
            Textarea::make('observacoes')->label('Observações gerais')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Identificação')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('numero')->label('Prontuário'),
                TextEntry::make('familia.responsavel.nome')->label('Responsável familiar')->placeholder('—'),
                TextEntry::make('familia.responsavel.nis')->label('NIS do responsável')->placeholder('—'),
                TextEntry::make('familia.codigo_familiar')->label('Código familiar (CadÚnico)')->placeholder('—'),
                TextEntry::make('unidade.nome')->label('Unidade de referência'),
                TextEntry::make('tecnico.name')->label('Técnico(a) de referência')->placeholder('—'),
                TextEntry::make('aberto_em')->label('Aberto em')->date('d/m/Y'),
                TextEntry::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state, Prontuario $record) => $state === 'arquivado' ? "Arquivado em {$record->arquivado_em?->format('d/m/Y')}" : 'Ativo')
                    ->color(fn ($state) => $state === 'ativo' ? 'success' : 'gray'),
                TextEntry::make('forma_ingresso')->label('Forma de acesso')->formatStateUsing(fn ($state) => Suas::FORMAS_INGRESSO[$state] ?? $state)->columnSpan(2),
                TextEntry::make('renda')->label('Renda per capita')
                    ->state(fn (Prontuario $record) => $record->rendaPerCapita())->money('BRL')->placeholder('Não informada'),
                TextEntry::make('familia.cadunico_atualizado_em')->label('CadÚnico atualizado em')->date('d/m/Y')->placeholder('—')
                    ->color(fn ($state) => $state && $state->lt(now()->subYears(2)) ? 'danger' : null),
                TextEntry::make('familia.endereco')->label('Endereço')->columnSpanFull()
                    ->formatStateUsing(fn ($state) => $state?->resumo())->placeholder('—'),
                TextEntry::make('motivo_arquivamento')->label('Motivo do arquivamento')->columnSpanFull()
                    ->visible(fn (Prontuario $record) => $record->situacao === 'arquivado'),
            ]),
            Section::make('Condições habitacionais')->columns(5)->columnSpanFull()->collapsible()->schema([
                TextEntry::make('moradia.tipo')->label('Domicílio')->formatStateUsing(fn ($state) => Suas::MORADIA['tipo'][$state] ?? $state)->placeholder('—'),
                TextEntry::make('moradia.material')->label('Paredes')->formatStateUsing(fn ($state) => Suas::MORADIA['material'][$state] ?? $state)->placeholder('—'),
                TextEntry::make('moradia.comodos')->label('Cômodos')->placeholder('—'),
                TextEntry::make('moradia.esgoto')->label('Esgoto')->formatStateUsing(fn ($state) => Suas::MORADIA['esgoto'][$state] ?? $state)->placeholder('—'),
                IconEntry::make('moradia.agua_canalizada')->label('Água canalizada')->boolean(),
                IconEntry::make('moradia.energia')->label('Energia')->boolean(),
                IconEntry::make('moradia.coleta_lixo')->label('Coleta de lixo')->boolean(),
                IconEntry::make('moradia.acessivel')->label('Acessível')->boolean(),
                IconEntry::make('moradia.area_risco')->label('Área de risco')->boolean()->trueColor('danger')->falseColor('success'),
            ]),
            Section::make('Vulnerabilidades')->columnSpanFull()->collapsible()->schema([
                TextEntry::make('vulnerabilidades')->hiddenLabel()->badge()->color('warning')->placeholder('Nenhuma registrada')
                    ->formatStateUsing(fn ($state) => Suas::VULNERABILIDADES[$state] ?? $state),
                TextEntry::make('observacoes')->label('Observações')->placeholder('—'),
            ]),
            Section::make('Educação')->columnSpanFull()->collapsible()
                ->description('Matrículas dos membros da família na rede municipal de ensino.')
                ->visible(fn () => Modulos::habilitado('educacao'))
                ->schema([
                    TextEntry::make('escolar')->hiddenLabel()->listWithLineBreaks()->placeholder('Nenhum membro matriculado na rede.')
                        ->state(fn (Prontuario $record) => static::situacaoEscolar($record)),
                ]),
        ]);
    }

    /** @return array<int, string> "Nome — escola, turma (situação)" dos membros com matrícula ativa. */
    public static function situacaoEscolar(Prontuario $prontuario): array
    {
        $alunoClass = Aluno::class;
        if (! class_exists($alunoClass)) {
            return [];
        }

        return $alunoClass::with(['pessoa', 'matriculaAtual.escola', 'matriculaAtual.turma'])
            ->whereIn('pessoa_id', Pessoa::where('familia_id', $prontuario->familia_id)->select('id'))
            ->get()
            ->filter(fn ($aluno) => $aluno->matriculaAtual)
            ->map(fn ($aluno) => $aluno->pessoa->nomeExibicao().' — '.$aluno->matriculaAtual->escola?->nome
                .($aluno->matriculaAtual->turma ? ', '.$aluno->matriculaAtual->turma->nome : ', aguardando turma')
                .($aluno->beneficiario_bolsa_familia ? ' · Bolsa Família' : ''))
            ->values()->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['familia.responsavel', 'unidade', 'tecnico'])
                ->addSelect(['ultimo_atendimento' => Atendimento::selectRaw('max(data)')
                    ->whereColumn('soc_atendimentos.familia_id', 'soc_prontuarios.familia_id')]))
            ->columns([
                TextColumn::make('numero')->label('Nº')->sortable()->searchable(),
                TextColumn::make('familia.responsavel.nome')->label('Responsável familiar')
                    ->description(fn (Prontuario $record) => 'Família #'.$record->familia_id.($record->familia?->codigo_familiar ? " · CadÚnico {$record->familia->codigo_familiar}" : ''))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('familia', fn ($f) => $f->buscar($search))),
                TextColumn::make('unidade.nome')->label('Unidade'),
                TextColumn::make('tecnico.name')->label('Técnico(a)')->placeholder('—'),
                TextColumn::make('ultimo_atendimento')->label('Último atendimento')->dateTime('d/m/Y')->placeholder('Nenhum')->sortable(),
                TextColumn::make('situacao')->label('Situação')->badge()->formatStateUsing(fn ($state) => ucfirst($state))
                    ->color(fn ($state) => $state === 'ativo' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(['ativo' => 'Ativo', 'arquivado' => 'Arquivado'])->default('ativo'),
                SelectFilter::make('unidade_id')->label('Unidade')->options(fn () => Suas::unidades()->pluck('nome', 'id')),
                Filter::make('meus')->label('Sou o(a) técnico(a) de referência')->query(fn ($query) => $query->where('tecnico_id', auth()->id())),
                Filter::make('sem_atendimento')->label('Sem atendimento há mais de 90 dias')
                    ->query(fn ($query) => $query->whereNotExists(fn ($q) => $q->from('soc_atendimentos')
                        ->whereColumn('soc_atendimentos.familia_id', 'soc_prontuarios.familia_id')->where('data', '>=', now()->subDays(90)))),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->defaultSort('numero', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            MembrosRelationManager::class,
            AcompanhamentosRelationManager::class,
            AtendimentosRelationManager::class,
            EncaminhamentosRelationManager::class,
            VisitasRelationManager::class,
            ViolacoesRelationManager::class,
            MedidasRelationManager::class,
            ScfvRelationManager::class,
            BeneficiosRelationManager::class,
            AcessosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProntuarios::route('/'),
            'create' => CreateProntuario::route('/create'),
            'view' => ViewProntuario::route('/{record}'),
            'edit' => EditProntuario::route('/{record}/edit'),
        ];
    }
}
