<?php

namespace App\Filament\App\Resources\Perfis;

use App\Filament\App\Resources\Perfis\Pages\CreatePerfil;
use App\Filament\App\Resources\Perfis\Pages\EditPerfil;
use App\Filament\App\Resources\Perfis\Pages\ListPerfis;
use App\Models\Perfil;
use App\Support\Modulos\Modulos;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;

/** Perfis de acesso do órgão: permissões agrupadas por módulo e funcionalidade contratada. */
class PerfilResource extends Resource
{
    protected static ?string $model = Perfil::class;

    protected static ?string $slug = 'perfis';

    protected static ?string $modelLabel = 'perfil de acesso';

    protected static ?string $pluralModelLabel = 'perfis de acesso';

    // Filament capitaliza cada palavra ("Perfis De Acesso"); em português só a primeira.
    public static function getTitleCaseModelLabel(): string
    {
        return ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return ucfirst(static::getPluralModelLabel());
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $recordTitleAttribute = 'rotulo';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web')->disponiveis();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('rotulo')->label('Nome do perfil')->required()->maxLength(120),
                Textarea::make('descricao')->label('Descrição')->rows(2),
            ]),
            Section::make('Permissões')->columnSpanFull()
                ->description('O perfil de administrador tem sempre todas as permissões das funcionalidades contratadas e não pode ser alterado.')
                ->visible(fn (?Perfil $record) => $record?->protegido() ?? false),
            ...static::gruposDePermissoes(),
        ]);
    }

    /** Uma seção por módulo licenciado, com uma lista por funcionalidade contratada. */
    private static function gruposDePermissoes(): array
    {
        return collect(Modulos::catalogo())
            ->filter(fn ($m, $modulo) => Modulos::habilitado($modulo) && ($m['recursos'] ?? []) !== [])
            ->map(fn ($m, $modulo) => Section::make($m['nome'])->collapsible()->columnSpanFull()
                ->visible(fn (?Perfil $record) => ! ($record?->protegido() ?? false))
                ->schema(collect($m['recursos'])
                    ->filter(fn ($r, $recurso) => Modulos::habilitado("{$modulo}.{$recurso}") && ($r['permissoes'] ?? []) !== [])
                    ->map(fn ($r, $recurso) => CheckboxList::make('grupos.'.static::chaveGrupo($modulo, $recurso))
                        ->label($r['nome'])->options($r['permissoes'])->bulkToggleable())
                    ->values()->all()))
            ->values()->all();
    }

    public static function chaveGrupo(string $modulo, string $recurso): string
    {
        return Str::slug($modulo, '_').'__'.$recurso;
    }

    /** Permissões atuais do perfil agrupadas como no formulário. */
    public static function gruposDoPerfil(Perfil $perfil): array
    {
        return $perfil->permissions->pluck('name')
            ->map(fn ($nome) => [$nome, Modulos::permissoes()[$nome] ?? null])
            ->filter(fn ($p) => $p[1] !== null)
            ->groupBy(fn ($p) => static::chaveGrupo($p[1]['modulo'], $p[1]['recurso']))
            ->map(fn ($itens) => $itens->pluck(0)->values()->all())
            ->all();
    }

    /**
     * Grava as permissões escolhidas. Só aceita permissões de funcionalidades contratadas e
     * preserva as que o perfil já tinha em funcionalidades hoje desligadas (voltam se religar).
     */
    public static function salvarPermissoes(Perfil $perfil, array $grupos): void
    {
        $liberadas = collect(array_keys(Modulos::permissoes()))->filter(fn ($p) => Modulos::permissaoLiberada($p));
        $escolhidas = collect($grupos)->flatten()->intersect($liberadas);
        $preservadas = $perfil->permissions()->pluck('name')->diff($liberadas);

        $ids = Permission::where('guard_name', 'web')->whereIn('name', $escolhidas->merge($preservadas)->unique())->pluck('id');
        $perfil->auditSync('permissions', $ids);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $perfil->unsetRelation('permissions');
    }

    public static function nomeTecnicoUnico(string $rotulo): string
    {
        $base = Str::limit(Str::slug($rotulo, '_'), 50, '') ?: 'perfil';
        $nome = $base;
        for ($i = 2; Perfil::where('name', $nome)->where('guard_name', 'web')->exists(); $i++) {
            $nome = "{$base}_{$i}";
        }

        return $nome;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('permissions')->withCount('users'))
            ->columns([
                TextColumn::make('rotulo')->label('Perfil')->searchable(['rotulo', 'name'])->sortable()
                    ->formatStateUsing(fn ($state, Perfil $record) => $record->nomeExibicao())
                    ->description(fn (Perfil $record) => $record->descricao),
                TextColumn::make('origem')->label('Origem')->badge()
                    ->state(fn (Perfil $record) => match (true) {
                        $record->protegido() => 'Sistema',
                        $record->modulo !== null => 'Padrão: '.(Modulos::catalogo()[$record->modulo]['area'] ?? $record->modulo),
                        default => 'Criado pelo órgão',
                    })
                    ->color(fn ($state) => $state === 'Criado pelo órgão' ? 'success' : 'gray'),
                TextColumn::make('permissoes')->label('Permissões ativas')
                    ->state(fn (Perfil $record) => $record->permissions->filter(fn ($p) => Modulos::permissaoLiberada($p->name))->count()),
                TextColumn::make('users_count')->label('Usuários'),
            ])
            ->recordActions([
                Action::make('duplicar')->label('Duplicar')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                    ->authorize(fn () => auth()->user()->can('create', Perfil::class))
                    ->schema([TextInput::make('rotulo')->label('Nome do novo perfil')->required()->maxLength(120)])
                    ->fillForm(fn (Perfil $record) => ['rotulo' => $record->nomeExibicao().' (cópia)'])
                    ->action(function (array $data, Perfil $record) {
                        $novo = Perfil::create(['name' => static::nomeTecnicoUnico($data['rotulo']), 'guard_name' => 'web',
                            'rotulo' => $data['rotulo'], 'descricao' => $record->descricao]);
                        static::salvarPermissoes($novo, $record->permissions->pluck('name')->all());
                    })
                    ->successNotificationTitle('Perfil duplicado.'),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('rotulo');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPerfis::route('/'),
            'create' => CreatePerfil::route('/create'),
            'edit' => EditPerfil::route('/{record}/edit'),
        ];
    }
}
