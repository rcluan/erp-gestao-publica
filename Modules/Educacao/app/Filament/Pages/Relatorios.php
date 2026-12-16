<?php

namespace Modules\Educacao\Filament\Pages;

use App\Support\Modulos\Modulos;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Turma;
use UnitEnum;

/** Central de relatórios em PDF do módulo. */
class Relatorios extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPrinter;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?string $navigationLabel = 'Relatórios';

    protected static ?string $title = 'Relatórios da educação';

    protected static ?string $slug = 'educacao/relatorios';

    protected static ?int $navigationSort = 50;

    /** tipo => [rótulo, grupo, permissões (qualquer uma), funcionalidade] */
    public const TIPOS = [
        'quantitativo' => ['Quantitativo de matrículas e vagas (por escola/turma)', 'Matrículas e frequência', ['edu.relatorios.visualizar'], 'nucleo'],
        'lista-turma' => ['Relação de alunos da turma', 'Matrículas e frequência', ['edu.relatorios.visualizar'], 'nucleo'],
        'mapa-frequencia' => ['Mapa de frequência mensal da turma', 'Matrículas e frequência', ['edu.relatorios.visualizar'], 'diario'],
        'bolsa-familia' => ['Frequência dos beneficiários do Bolsa Família', 'Matrículas e frequência', ['edu.relatorios.visualizar'], 'diario'],
        'transporte' => ['Transporte escolar: rotas, ocupação e pendências', 'Transporte escolar', ['edu.transporte.gerenciar', 'edu.relatorios.visualizar'], 'transporte'],
        'refeicoes' => ['Refeições servidas no mês', 'Alimentação escolar', ['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar'], 'alimentacao'],
        'estoque' => ['Posição de estoque de gêneros', 'Alimentação escolar', ['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar'], 'alimentacao'],
        'restricoes-alimentares' => ['Alunos com restrições alimentares', 'Alimentação escolar', ['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar'], 'alimentacao'],
        'agricultura-familiar' => ['PNAE: aquisições da agricultura familiar', 'Alimentação escolar', ['edu.alimentacao.gerenciar'], 'alimentacao'],
    ];

    /** @return array<string, array<string, string>> opções agrupadas permitidas ao usuário */
    public static function tiposPermitidos(): array
    {
        $user = auth()->user();

        return collect(self::TIPOS)->filter(fn ($t) => Modulos::habilitado('educacao.'.$t[3]) && $user?->canAny($t[2]))
            ->groupBy(fn ($t) => $t[1], preserveKeys: true)
            ->map(fn ($g) => $g->map(fn ($t) => $t[0])->all())->all();
    }

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Modulos::habilitado('educacao') && self::tiposPermitidos() !== [];
    }

    public function mount(): void
    {
        $this->form->fill(['tipo' => collect(self::tiposPermitidos())->flatMap(fn ($g) => array_keys($g))->first(), 'mes' => now()->format('Y-m'), 'local' => Locais::podeCentral() ? Locais::CENTRAL : null]);
    }

    private function precisa(string $campo): bool
    {
        $tipo = $this->data['tipo'] ?? null;

        return match ($campo) {
            'turma' => in_array($tipo, ['lista-turma', 'mapa-frequencia'], true),
            'mes' => in_array($tipo, ['mapa-frequencia', 'bolsa-familia', 'refeicoes'], true),
            'local' => $tipo === 'estoque',
            'escola' => in_array($tipo, ['quantitativo', 'lista-turma', 'mapa-frequencia', 'bolsa-familia', 'refeicoes', 'restricoes-alimentares'], true),
            'ano' => $tipo === 'agricultura-familiar',
            'componente' => $tipo === 'mapa-frequencia',
            default => false,
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->columns(2)->schema([
                Select::make('tipo')->label('Relatório')->options(fn () => self::tiposPermitidos())->required()->live()->columnSpanFull()
                    ->in(fn () => collect(self::tiposPermitidos())->flatMap(fn ($g) => array_keys($g))->all()),
                Select::make('escola')->label('Escola')->placeholder('Toda a rede visível')->live()->searchable()->visible(fn () => $this->precisa('escola'))
                    ->options(fn () => Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                    ->afterStateUpdated(fn () => $this->data['turma'] = null),
                Select::make('turma')->label('Turma')->required(fn () => $this->precisa('turma'))->visible(fn () => $this->precisa('turma'))->live()->searchable()
                    ->options(fn () => Turma::visiveisPara(auth()->user())->with('escola')
                        ->where('ano_letivo_id', AnoLetivo::corrente()?->id)
                        ->when($this->data['escola'] ?? null, fn ($query, $e) => $query->where('escola_id', $e))
                        ->orderBy('nome')->get()->mapWithKeys(fn (Turma $t) => [$t->id => "{$t->nome} — {$t->escola->nome}"])),
                TextInput::make('mes')->label('Mês de referência')->type('month')
                    ->required(fn () => $this->precisa('mes'))->visible(fn () => $this->precisa('mes')),
                Select::make('local')->label('Local do estoque')->options(fn () => Locais::opcoes())
                    ->required(fn () => $this->precisa('local'))->visible(fn () => $this->precisa('local')),
                Select::make('ano')->label('Exercício (ano letivo)')->options(fn () => AnoLetivo::orderByDesc('ano')->pluck('ano', 'id'))
                    ->default(fn () => AnoLetivo::corrente()?->id)->visible(fn () => $this->precisa('ano')),
                Select::make('componente')->label('Componente')->placeholder('Todos')->visible(fn () => $this->precisa('componente') && filled($this->data['turma'] ?? null))
                    ->options(fn () => ($t = Turma::find($this->data['turma'] ?? 0)) ? $t->serie->componentes()->orderBy('nome')->pluck('nome', 'edu_componentes.id') : []),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('gerar')
                ->footer([Action::make('gerar')->label('Gerar PDF')->icon(Heroicon::OutlinedPrinter)->submit('gerar')]),
        ]);
    }

    public function gerar(): void
    {
        $this->js('window.open('.json_encode($this->urlDoRelatorio($this->form->getState())).", '_blank')");
    }

    public function urlDoRelatorio(array $d): string
    {
        return match ($d['tipo']) {
            'lista-turma' => route('educacao.documento', ['tipo' => 'lista-turma', 'id' => $d['turma']]),
            'mapa-frequencia' => route('educacao.documento', array_filter(['tipo' => 'mapa-frequencia', 'id' => $d['turma'], 'mes' => $d['mes'], 'componente' => $d['componente'] ?? null])),
            'estoque' => route('educacao.relatorio', ['tipo' => 'estoque', 'local' => $d['local']]),
            'agricultura-familiar' => route('educacao.relatorio', array_filter(['tipo' => 'agricultura-familiar', 'ano' => $d['ano'] ?? null])),
            'transporte' => route('educacao.relatorio', ['tipo' => 'transporte']),
            default => route('educacao.relatorio', array_filter(['tipo' => $d['tipo'], 'escola' => $d['escola'] ?? null, 'mes' => in_array($d['tipo'], ['bolsa-familia', 'refeicoes'], true) ? ($d['mes'] ?? null) : null])),
        };
    }
}
