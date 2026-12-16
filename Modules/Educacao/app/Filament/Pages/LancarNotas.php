<?php

namespace Modules\Educacao\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Filament\Concerns\PaginaDoDiario;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Nota;
use Modules\Educacao\Models\Periodo;
use UnitEnum;

/** Lançamento de notas (0–10) ou pareceres descritivos por turma, componente e período. */
class LancarNotas extends Page
{
    use PaginaDoDiario;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?string $navigationLabel = 'Notas e pareceres';

    protected static ?string $title = 'Diário de classe — notas e pareceres';

    protected static ?string $slug = 'educacao/notas';

    protected static ?int $navigationSort = 41;

    private function conceitual(): bool
    {
        return (bool) $this->turmaSelecionada()?->serie->avaliacao_conceitual;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->columns(4)->schema([
                $this->campoTurma()->columnSpan(2),
                $this->campoComponente(),
                Select::make('periodo_id')->label('Período')->required()->live()
                    ->options(fn () => $this->turmaSelecionada()
                        ? Periodo::where('ano_letivo_id', $this->turmaSelecionada()->ano_letivo_id)->orderBy('numero')->pluck('nome', 'id')
                        : [])
                    ->afterStateUpdated(fn () => $this->carregar()),
            ]),
            Section::make(fn () => $this->conceitual() ? 'Pareceres descritivos' : 'Notas (0 a 10)')
                ->visible(fn () => filled($this->data['periodo_id'] ?? null))
                ->schema([
                    Repeater::make('alunos')->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)
                        ->columns(4)->defaultItems(0)
                        ->schema([
                            Hidden::make('matricula_id'),
                            TextInput::make('nome')->hiddenLabel()->disabled()->dehydrated(false)->columnSpan(2),
                            TextInput::make('nota')->label('Nota')->numeric()->minValue(0)->maxValue(10)->step(0.1)
                                ->hidden(fn () => $this->conceitual()),
                            Textarea::make('parecer')->label(fn () => $this->conceitual() ? 'Parecer' : 'Observação')->rows(fn () => $this->conceitual() ? 3 : 1)
                                ->columnSpan(fn () => $this->conceitual() ? 2 : 1),
                        ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('salvar')
                ->footer([Action::make('salvar')->label('Salvar lançamentos')->submit('salvar')]),
        ]);
    }

    public function carregar(): void
    {
        $turma = $this->turmaSelecionada();
        $periodo = $this->data['periodo_id'] ?? null;
        $alunos = [];

        if ($turma && $periodo && ($this->componenteId() || $this->conceitual())) {
            $notas = Nota::where('periodo_id', $periodo)
                ->when($this->componenteId(), fn ($query, $c) => $query->where('componente_id', $c), fn ($query) => $query->whereNull('componente_id'))
                ->get()->keyBy('matricula_id');

            $alunos = Matricula::with('aluno.pessoa')->where('turma_id', $turma->id)->where('situacao', 'cursando')->get()
                ->sortBy(fn (Matricula $m) => mb_strtolower($m->aluno->nome()))
                ->map(fn (Matricula $m) => [
                    'matricula_id' => $m->id,
                    'nome' => $m->aluno->nome(),
                    'nota' => $notas->get($m->id)?->nota,
                    'parecer' => $notas->get($m->id)?->parecer,
                ])->values()->all();
        }

        $this->form->fill([...$this->data, 'alunos' => $alunos]);
    }

    public function salvar(): void
    {
        $dados = $this->form->getState();

        try {
            $total = app(Diario::class)->lancarNotas(
                auth()->user(), $this->turmaSelecionada(), $this->componenteId(), Periodo::findOrFail($dados['periodo_id']),
                collect($dados['alunos'] ?? [])->mapWithKeys(fn ($a) => [(int) $a['matricula_id'] => [
                    'nota' => ($a['nota'] ?? '') === '' ? null : (float) $a['nota'],
                    'parecer' => $a['parecer'] ?? null,
                ]])->all(),
            );
        } catch (ValidationException $e) {
            throw $this->erros($e);
        }

        Notification::make()->title("{$total} lançamento(s) salvo(s).")->success()->send();
    }
}
