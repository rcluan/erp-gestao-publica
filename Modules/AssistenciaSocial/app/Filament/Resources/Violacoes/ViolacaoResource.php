<?php

namespace Modules\AssistenciaSocial\Filament\Resources\Violacoes;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Modules\AssistenciaSocial\Filament\Resources\Violacoes\Pages\ManageViolacoes;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\Acompanhamento;
use Modules\AssistenciaSocial\Models\Violacao;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Violações de direitos identificadas ou notificadas (CREAS/PAEFI). Relato cifrado e restrito à unidade. */
class ViolacaoResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.prontuario.gerenciar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = Violacao::class;

    protected static ?string $slug = 'social/violacoes';

    protected static ?string $modelLabel = 'violação de direitos';

    protected static ?string $pluralModelLabel = 'violações de direitos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 60;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            CamposSuas::pessoa('pessoa_id', 'Pessoa em situação de violação')->columnSpan(2),
            CamposSuas::unidade(),
            DatePicker::make('data_conhecimento')->label('Data do conhecimento')->required()->default(today())->maxDate(today()),
            Select::make('origem')->label('Origem da demanda')->options(Suas::ORIGENS_VIOLACAO)->required(),
            Select::make('vinculo_autor')->label('Vínculo do(a) autor(a) com a vítima')->options(Suas::VINCULOS_AUTOR),
            CheckboxList::make('tipos')->label('Tipos de violação')->options(Suas::VIOLACOES)->required()->columns(3)->columnSpanFull(),
            Select::make('acompanhamento_id')->label('Acompanhamento (PAEFI/PAIF) vinculado')->columnSpanFull()
                ->options(fn ($get) => $get('pessoa_id') ? Acompanhamento::visiveisPara(auth()->user())->with('prontuario')->where('situacao', 'em_andamento')
                    ->whereHas('prontuario', fn ($q) => $q->where('familia_id', Pessoa::find($get('pessoa_id'))?->familia_id))
                    ->get()->mapWithKeys(fn (Acompanhamento $a) => [$a->id => strtoupper($a->servico).' — prontuário '.$a->prontuario->numero])->all() : []),
            Textarea::make('descricao')->label('Relato (sigiloso)')->rows(4)->columnSpanFull()
                ->helperText('Cifrado no banco; visível só à equipe técnica da unidade.')
                ->visible(fn (?Violacao $record) => $record ? $record->relatoVisivelPara(auth()->user()) : auth()->user()->can('social.prontuario.visualizar')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['pessoa', 'unidade']))
            ->columns([
                TextColumn::make('data_conhecimento')->label('Conhecimento')->date('d/m/Y')->sortable(),
                TextColumn::make('pessoa.nome')->label('Pessoa')->searchable()
                    ->formatStateUsing(fn ($state, Violacao $record) => $record->pessoa->nomeExibicao())
                    ->description(fn (Violacao $record) => implode(' · ', Suas::publicoDaPessoa($record->pessoa))),
                TextColumn::make('tipos')->label('Violações')->badge()->color('danger')->formatStateUsing(fn ($state) => Suas::VIOLACOES[$state] ?? $state),
                TextColumn::make('origem')->formatStateUsing(fn ($state) => Suas::ORIGENS_VIOLACAO[$state] ?? $state),
                TextColumn::make('unidade.nome')->label('Unidade')->toggleable(),
                TextColumn::make('situacao')->label('Situação')->badge()
                    ->formatStateUsing(fn ($state, Violacao $record) => $state === 'ativa' ? 'Em acompanhamento' : 'Encerrada em '.$record->encerrada_em?->format('d/m/Y'))
                    ->color(fn ($state) => $state === 'ativa' ? 'warning' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('situacao')->label('Situação')->options(['ativa' => 'Em acompanhamento', 'encerrada' => 'Encerrada']),
                SelectFilter::make('origem')->options(Suas::ORIGENS_VIOLACAO),
                SelectFilter::make('tipo')->label('Tipo')->options(Suas::VIOLACOES)
                    ->query(fn ($query, array $data) => $query->when($data['value'] ?? null, fn ($q, $tipo) => $q->whereJsonContains('tipos', $tipo))),
            ])
            ->recordActions([
                Action::make('relato')->label('Relato')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->visible(fn (Violacao $record) => filled($record->descricao) && $record->relatoVisivelPara(auth()->user()))
                    ->modalContent(fn (Violacao $record) => new HtmlString('<div style="white-space: pre-wrap">'.e($record->descricao).'</div>'))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Fechar'),
                Action::make('encerrar')->label('Encerrar')->icon(Heroicon::OutlinedCheckCircle)->color('gray')->requiresConfirmation()
                    ->visible(fn (Violacao $record) => $record->situacao === 'ativa' && static::canEdit($record))
                    ->action(fn (Violacao $record) => $record->update(['situacao' => 'encerrada', 'encerrada_em' => today()])),
                EditAction::make(),
            ])
            ->defaultSort('data_conhecimento', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageViolacoes::route('/')];
    }
}
