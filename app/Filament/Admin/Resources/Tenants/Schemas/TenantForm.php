<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use App\Actions\CriarOrgao;
use App\Models\Tenant;
use App\Support\Modulos\Modulos;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Identificação do órgão')->columns(3)->columnSpanFull()->schema([
                TextInput::make('nome')->label('Nome oficial')->required()->maxLength(255)->columnSpan(2)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                        if ($operation === 'create' && blank($get('id'))) {
                            $set('id', CriarOrgao::gerarId((string) $state));
                        }
                    }),
                TextInput::make('id')->label('Identificador')
                    ->helperText('Define o schema do banco (tenant_<id>). Não pode ser alterado.')
                    ->required()->maxLength(40)->regex('/^[a-z][a-z0-9_]*$/')
                    ->unique(table: 'tenants', column: 'id', ignoreRecord: true)
                    ->disabledOn('edit'),
                Select::make('tipo')->options(Tenant::TIPOS)->default('prefeitura')->required(),
                TextInput::make('cnpj')->label('CNPJ')->mask('99.999.999/9999-99')
                    ->unique(table: 'tenants', column: 'cnpj', ignoreRecord: true),
                Select::make('uf')->label('UF')->options(array_combine(self::UFS, self::UFS))->searchable(),
                TextInput::make('municipio_ibge')->label('Código IBGE do município')->length(7)->numeric(),
                Toggle::make('ativo')->default(true)->inline(false)
                    ->helperText('Órgão inativo não consegue acessar o sistema.'),
            ]),

            Section::make('Acesso')->columnSpanFull()->visibleOn('create')->schema([
                TextInput::make('dominio')->label('Domínio')
                    ->helperText('Ex.: ico.seudominio.com.br — em desenvolvimento use <id>.localhost')
                    ->required()->maxLength(255)
                    ->unique(table: 'domains', column: 'domain'),
            ]),

            Section::make('Identidade visual (white-label)')->columns(3)->columnSpanFull()->schema([
                TextInput::make('nome_exibicao')->label('Nome exibido no sistema')->placeholder('Usa o nome oficial se vazio'),
                ColorPicker::make('cor_primaria')->label('Cor principal')->default('#1d4ed8'),
                FileUpload::make('brasao_path')->label('Brasão')->image()->disk('branding')->directory('brasoes')
                    ->maxSize(1024),
            ]),

            Section::make('Módulos licenciados')->columnSpanFull()
                ->description('O que o contrato deste órgão cobre. O núcleo está sempre incluído.')
                ->schema([
                    CheckboxList::make('modulos_licenciados')->hiddenLabel()->live()
                        ->options(Modulos::opcoesLicenciaveis())->columns(2)->bulkToggleable(),
                    ...self::funcionalidades(),
                ]),

            Section::make('Administrador do órgão')->columns(3)->columnSpanFull()->visibleOn('create')
                ->description('Primeiro usuário, com perfil "administrador", criado no schema do órgão.')
                ->schema([
                    TextInput::make('admin.name')->label('Nome')->required(),
                    TextInput::make('admin.email')->label('E-mail')->email()->required(),
                    TextInput::make('admin.password')->label('Senha inicial')->password()->revealable()
                        ->required()->minLength(8),
                ]),
        ]);
    }

    /** Uma lista de funcionalidades opcionais por módulo, visível quando o módulo está marcado. */
    private static function funcionalidades(): array
    {
        return collect(Modulos::catalogo())
            ->filter(fn ($m, $slug) => Modulos::recursosOpcionais($slug) !== [])
            ->map(fn ($m, $slug) => CheckboxList::make("recursos.{$slug}")
                ->label("Funcionalidades contratadas: {$m['nome']}")
                ->helperText('Desmarcar esconde a funcionalidade do órgão sem apagar os dados já registrados.')
                ->options(Modulos::recursosOpcionais($slug))->columns(2)->bulkToggleable()
                ->default(array_keys(Modulos::recursosOpcionais($slug)))
                ->visible(fn (Get $get) => in_array($slug, $get('modulos_licenciados') ?? [], true)))
            ->values()->all();
    }

    /** Monta slug => funcionalidades a partir do formulário (só módulos marcados). */
    public static function licencasDoFormulario(array $data): array
    {
        return collect($data['modulos_licenciados'] ?? [])->mapWithKeys(fn ($slug) => [
            $slug => Modulos::recursosOpcionais($slug) === [] || ! array_key_exists($slug, $data['recursos'] ?? [])
                ? null : array_values($data['recursos'][$slug] ?? []),
        ])->all();
    }

    public const UFS = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];
}
