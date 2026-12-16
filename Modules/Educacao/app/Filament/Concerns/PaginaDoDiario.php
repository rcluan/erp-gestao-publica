<?php

namespace Modules\Educacao\Filament\Concerns;

use App\Support\Modulos\Modulos;
use Filament\Forms\Components\Select;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\Turma;

/** Base comum das telas do diário: acesso, seleção de turma/componente e erros no formulário. */
trait PaginaDoDiario
{
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Modulos::habilitado('educacao.diario')
            && (auth()->user()?->canAny(['edu.diario.lancar', 'edu.diario.todas']) ?? false);
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function turmaSelecionada(): ?Turma
    {
        $id = $this->data['turma_id'] ?? null;

        return $id ? Turma::doDiario(auth()->user())->with(['serie', 'anoLetivo'])->find($id) : null;
    }

    protected function campoTurma(): Select
    {
        return Select::make('turma_id')->label('Turma')->required()->searchable()->live()
            ->options(fn () => Turma::doDiario(auth()->user())->with('escola')->where('ativo', true)
                ->whereHas('anoLetivo', fn ($query) => $query->where('situacao', '!=', 'encerrado'))
                ->orderBy('nome')->get()->mapWithKeys(fn (Turma $t) => [$t->id => "{$t->nome} — {$t->escola->nome}"]))
            ->afterStateUpdated(function () {
                $this->data['componente_id'] = null;
                $this->carregar();
            });
    }

    protected function campoComponente(): Select
    {
        return Select::make('componente_id')->label('Componente curricular')->live()
            ->options(fn () => $this->turmaSelecionada()?->componentesPara(auth()->user())->pluck('nome', 'id') ?? [])
            ->visible(fn () => $this->turmaSelecionada() && ! $this->turmaSelecionada()->serie->avaliacao_conceitual)
            ->required(fn () => $this->turmaSelecionada() && ! $this->turmaSelecionada()->serie->avaliacao_conceitual)
            ->afterStateUpdated(fn () => $this->carregar());
    }

    protected function componenteId(): ?int
    {
        $turma = $this->turmaSelecionada();

        return $turma && ! $turma->serie->avaliacao_conceitual && ! empty($this->data['componente_id'])
            ? (int) $this->data['componente_id'] : null;
    }

    /** Erros de regra de negócio ("campo" → "data.campo"). */
    protected function erros(ValidationException $e): ValidationException
    {
        return ValidationException::withMessages(
            collect($e->errors())->mapWithKeys(fn ($m, $campo) => ['data.'.($campo === 'notas' ? 'alunos' : $campo) => $m])->all(),
        );
    }

    abstract public function carregar(): void;
}
