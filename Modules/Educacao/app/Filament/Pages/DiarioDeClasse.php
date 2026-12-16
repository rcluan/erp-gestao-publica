<?php

namespace Modules\Educacao\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Modules\Educacao\Models\Aula;
use Modules\Educacao\Models\Matricula;
use UnitEnum;

/** Registro de aula e chamada (frequência) por turma, componente e data. */
class DiarioDeClasse extends Page
{
    use PaginaDoDiario;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Educação';

    protected static ?string $navigationLabel = 'Diário de classe';

    protected static ?string $title = 'Diário de classe — frequência';

    protected static ?string $slug = 'educacao/diario';

    protected static ?int $navigationSort = 40;

    public function mount(): void
    {
        $this->form->fill(['data' => now()->toDateString(), 'quantidade' => 1, 'alunos' => []]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mapa')->label('Mapa de frequência do mês')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->visible(fn () => filled($this->data['turma_id'] ?? null))
                ->url(fn () => route('educacao.documento', array_filter([
                    'tipo' => 'mapa-frequencia', 'id' => $this->data['turma_id'],
                    'mes' => substr($this->data['data'] ?? now()->toDateString(), 0, 7),
                    'componente' => $this->componenteId(),
                ])), shouldOpenInNewTab: true),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()->columns(4)->schema([
                $this->campoTurma()->columnSpan(2),
                $this->campoComponente(),
                DatePicker::make('data')->label('Data da aula')->required()->live()->maxDate(now())
                    ->afterStateUpdated(fn () => $this->carregar()),
                TextInput::make('quantidade')->label('Nº de aulas')->numeric()->minValue(1)->maxValue(10)->required(),
                Textarea::make('conteudo')->label('Conteúdo / objetos de conhecimento')->rows(2)->columnSpan(3),
            ]),
            Section::make('Chamada')->description('Desmarque os alunos ausentes. Falta justificada (atestado) é abonada no cálculo da frequência.')
                ->visible(fn () => filled($this->data['turma_id'] ?? null))
                ->schema([
                    Repeater::make('alunos')->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)
                        ->columns(4)->defaultItems(0)
                        ->schema([
                            Hidden::make('matricula_id'),
                            TextInput::make('nome')->hiddenLabel()->disabled()->dehydrated(false)->columnSpan(2),
                            Toggle::make('presente')->label('Presente')->inline(false)->live(),
                            Checkbox::make('justificada')->label('Falta justificada')->inline(false)
                                ->visible(fn ($get) => ! $get('presente')),
                        ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('salvar')
                ->footer([Action::make('salvar')->label('Salvar chamada')->submit('salvar')]),
        ]);
    }

    /** Monta a lista de alunos da data e recupera uma chamada já registrada. */
    public function carregar(): void
    {
        $turma = $this->turmaSelecionada();
        $alunos = [];

        if ($turma && ($this->componenteId() || $turma->serie->avaliacao_conceitual || $turma->componentesPara(auth()->user())->isEmpty())) {
            $data = $this->data['data'] ?? now()->toDateString();
            $aula = Aula::with('frequencias')->where('turma_id', $turma->id)->whereDate('data', $data)
                ->when($this->componenteId(), fn ($query, $c) => $query->where('componente_id', $c), fn ($query) => $query->whereNull('componente_id'))
                ->first();
            $freq = $aula?->frequencias->keyBy('matricula_id');

            $alunos = app(Diario::class)->alunosDaTurma($turma, $data)->map(fn (Matricula $m) => [
                'matricula_id' => $m->id,
                'nome' => $m->aluno->nome(),
                'presente' => $freq?->get($m->id)?->presente ?? true,
                'justificada' => $freq?->get($m->id)?->justificada ?? false,
            ])->all();

            $this->data['quantidade'] = $aula?->quantidade ?? 1;
            $this->data['conteudo'] = $aula?->conteudo;
        }

        $this->form->fill([...$this->data, 'alunos' => $alunos]);
    }

    public function salvar(): void
    {
        $dados = $this->form->getState();
        $turma = $this->turmaSelecionada();
        $alunos = collect($dados['alunos'] ?? []);

        try {
            app(Diario::class)->registrarAula(
                auth()->user(), $turma, $this->componenteId(), $dados['data'],
                $alunos->mapWithKeys(fn ($a) => [(int) $a['matricula_id'] => (bool) $a['presente']])->all(),
                $alunos->mapWithKeys(fn ($a) => [(int) $a['matricula_id'] => (bool) ($a['justificada'] ?? false)])->all(),
                (int) $dados['quantidade'], $dados['conteudo'] ?? null,
            );
        } catch (ValidationException $e) {
            throw $this->erros($e);
        }

        $faltas = $alunos->where('presente', false)->count();
        Notification::make()->title('Chamada salva')->body("{$alunos->count()} aluno(s), {$faltas} falta(s).")->success()->send();
    }
}
