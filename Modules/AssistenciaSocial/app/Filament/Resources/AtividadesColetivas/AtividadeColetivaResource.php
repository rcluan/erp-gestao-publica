<?php

namespace Modules\AssistenciaSocial\Filament\Resources\AtividadesColetivas;

use App\Filament\Concerns\RecursoDeModulo;
use App\Filament\Concerns\RotuloEmPortugues;
use App\Models\Pessoa;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\AssistenciaSocial\Filament\Resources\AtividadesColetivas\Pages\ManageAtividadesColetivas;
use Modules\AssistenciaSocial\Filament\Support\CamposSuas;
use Modules\AssistenciaSocial\Models\AtividadeColetiva;
use Modules\AssistenciaSocial\Support\Suas;
use UnitEnum;

/** Atendimentos coletivos: grupos e oficinas com famílias, palestras e campanhas. */
class AtividadeColetivaResource extends Resource
{
    use RecursoDeModulo, RotuloEmPortugues;

    protected static string $modulo = 'assistencia-social';

    protected static string $permissaoGerenciar = 'social.atendimentos.registrar';

    protected static ?string $permissaoVisualizar = 'social.prontuario.visualizar';

    protected static ?string $model = AtividadeColetiva::class;

    protected static ?string $slug = 'social/atividades-coletivas';

    protected static ?string $modelLabel = 'atividade coletiva';

    protected static ?string $pluralModelLabel = 'atividades coletivas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Assistência Social';

    protected static ?int $navigationSort = 50;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visiveisPara(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            CamposSuas::unidade(),
            DateTimePicker::make('data')->label('Data e hora')->required()->seconds(false)->default(now()),
            Select::make('tipo')->options(Suas::TIPOS_ATIVIDADE)->required()->default('grupo_familias'),
            CamposSuas::servico()->columnSpan(2)->default('paif'),
            TextInput::make('participantes_sem_cadastro')->label('Participantes sem cadastro')->numeric()->minValue(0)->default(0),
            TextInput::make('tema')->required()->maxLength(200)->columnSpanFull(),
            Select::make('participantes')->label('Participantes cadastrados')->multiple()->columnSpanFull()
                ->relationship('participantes', 'nome')
                ->searchable()->getSearchResultsUsing(fn (string $search) => CamposSuas::buscarPessoas($search))
                ->getOptionLabelFromRecordUsing(fn (Pessoa $record) => CamposSuas::rotuloPessoa($record)),
            Textarea::make('registro')->label('Registro da atividade')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('unidade')->withCount('participantes'))
            ->columns([
                TextColumn::make('data')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('tema')->wrap()->searchable()
                    ->description(fn (AtividadeColetiva $record) => Suas::TIPOS_ATIVIDADE[$record->tipo] ?? $record->tipo),
                TextColumn::make('servico')->label('Serviço')->formatStateUsing(fn ($state) => strtok(Suas::SERVICOS[$state] ?? $state, '—')),
                TextColumn::make('unidade.nome')->label('Unidade'),
                TextColumn::make('participantes')->label('Participantes')
                    ->state(fn (AtividadeColetiva $record) => $record->participantes_count + $record->participantes_sem_cadastro),
            ])
            ->filters([
                SelectFilter::make('unidade_id')->label('Unidade')->options(fn () => Suas::unidades()->pluck('nome', 'id')),
                SelectFilter::make('tipo')->options(Suas::TIPOS_ATIVIDADE),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('data', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAtividadesColetivas::route('/')];
    }
}
