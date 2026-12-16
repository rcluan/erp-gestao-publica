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

    public const TIPOS = [
        'quantitativo' => 'Quantitativo de matrículas e vagas (por escola/turma)',
        'lista-turma' => 'Relação de alunos da turma',
        'mapa-frequencia' => 'Mapa de frequência mensal da turma',
        'bolsa-familia' => 'Frequência dos beneficiários do Bolsa Família',
    ];

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Modulos::habilitado('educacao') && (auth()->user()?->can('edu.relatorios.visualizar') ?? false);
    }

    public function mount(): void
    {
        $this->form->fill(['tipo' => 'quantitativo', 'mes' => now()->format('Y-m')]);
    }

    private function precisa(string $campo): bool
    {
        $tipo = $this->data['tipo'] ?? null;

        return match ($campo) {
            'turma' => in_array($tipo, ['lista-turma', 'mapa-frequencia'], true),
            'mes' => in_array($tipo, ['mapa-frequencia', 'bolsa-familia'], true),
            'componente' => $tipo === 'mapa-frequencia',
            default => false,
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->columns(2)->schema([
                Select::make('tipo')->label('Relatório')->options(self::TIPOS)->required()->live()->columnSpanFull(),
                Select::make('escola')->label('Escola')->placeholder('Toda a rede visível')->live()->searchable()
                    ->options(fn () => Escola::visiveisPara(auth()->user())->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                    ->afterStateUpdated(fn () => $this->data['turma'] = null),
                Select::make('turma')->label('Turma')->required(fn () => $this->precisa('turma'))->visible(fn () => $this->precisa('turma'))->live()->searchable()
                    ->options(fn () => Turma::visiveisPara(auth()->user())->with('escola')
                        ->where('ano_letivo_id', AnoLetivo::corrente()?->id)
                        ->when($this->data['escola'] ?? null, fn ($query, $e) => $query->where('escola_id', $e))
                        ->orderBy('nome')->get()->mapWithKeys(fn (Turma $t) => [$t->id => "{$t->nome} — {$t->escola->nome}"])),
                TextInput::make('mes')->label('Mês de referência')->type('month')
                    ->required(fn () => $this->precisa('mes'))->visible(fn () => $this->precisa('mes')),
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
            default => route('educacao.relatorio', array_filter(['tipo' => $d['tipo'], 'escola' => $d['escola'] ?? null, 'mes' => $d['mes'] ?? null])),
        };
    }
}
