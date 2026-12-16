<?php

namespace Modules\Educacao\Services;

use Illuminate\Support\Collection;
use Modules\Educacao\Models\Frequencia;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Nota;

/**
 * Rendimento escolar de uma matrícula: notas por componente/período, médias,
 * frequência e situação. Falta justificada (abonada) conta como presença.
 */
class Rendimento
{
    public function __construct(private Matricula $matricula) {}

    public static function de(Matricula $matricula): self
    {
        return new self($matricula->loadMissing(['serie.componentes', 'anoLetivo.periodos']));
    }

    /** @return array{total: int, presencas: int, faltas: int, percentual: ?float} */
    public function frequencia(?int $componenteId = null): array
    {
        $linhas = Frequencia::query()
            ->join('edu_aulas', 'edu_aulas.id', '=', 'edu_frequencias.aula_id')
            ->where('edu_frequencias.matricula_id', $this->matricula->id)
            ->when($componenteId, fn ($q) => $q->where('edu_aulas.componente_id', $componenteId))
            ->selectRaw('coalesce(sum(edu_aulas.quantidade), 0) as total')
            ->selectRaw('coalesce(sum(case when edu_frequencias.presente or edu_frequencias.justificada then edu_aulas.quantidade else 0 end), 0) as presencas')
            ->first();

        $total = (int) $linhas->total;
        $presencas = (int) $linhas->presencas;

        return [
            'total' => $total, 'presencas' => $presencas, 'faltas' => $total - $presencas,
            'percentual' => $total > 0 ? round($presencas * 100 / $total, 1) : null,
        ];
    }

    /** Linhas do boletim: um item por componente (ou um único item para avaliação conceitual). */
    public function boletim(): Collection
    {
        $periodos = $this->matricula->anoLetivo->periodos;
        $notas = Nota::where('matricula_id', $this->matricula->id)->get()
            ->groupBy(fn (Nota $n) => (int) $n->componente_id);
        $media = (float) $this->matricula->anoLetivo->media_aprovacao;
        $freqMin = (float) $this->matricula->anoLetivo->frequencia_minima;

        $componentes = $this->matricula->serie->avaliacao_conceitual
            ? collect([null])
            : $this->matricula->serie->componentes->sortBy('nome')->values();

        return $componentes->map(function ($componente) use ($periodos, $notas, $media) {
            $doComponente = $notas->get((int) $componente?->id, collect())->keyBy('periodo_id');
            $porPeriodo = $periodos->mapWithKeys(fn ($p) => [$p->numero => $doComponente->get($p->id)]);
            $valores = $porPeriodo->filter(fn ($n) => $n?->nota !== null)->map(fn ($n) => (float) $n->nota);
            $freq = $this->frequencia($componente?->id);
            $completo = $valores->count() === $periodos->count() && $periodos->isNotEmpty();
            $mediaFinal = $valores->isNotEmpty() ? round($valores->avg(), 1) : null;

            return [
                'componente' => $componente?->nome ?? 'Avaliação descritiva',
                'componente_id' => $componente?->id,
                'notas' => $porPeriodo->map(fn ($n) => $n?->nota !== null ? (float) $n->nota : null)->all(),
                'pareceres' => $porPeriodo->map(fn ($n) => $n?->parecer)->filter()->all(),
                'media' => $mediaFinal,
                'frequencia' => $freq['percentual'],
                'faltas' => $freq['faltas'],
                'situacao' => match (true) {
                    $componente === null => null,
                    ! $completo => 'em_curso',
                    $mediaFinal >= $media => 'aprovado',
                    default => 'reprovado',
                },
                'abaixo_da_media' => $mediaFinal !== null && $mediaFinal < $media,
            ];
        });
    }

    /** Situação final calculada (aprovado/reprovado) ou null se ainda há notas pendentes. */
    public function resultadoFinal(): ?string
    {
        $freq = $this->frequencia()['percentual'];
        $freqMin = (float) $this->matricula->anoLetivo->frequencia_minima;

        if ($this->matricula->serie->avaliacao_conceitual) {
            // Educação Infantil: sem retenção (LDB art. 31); exige apenas registro de frequência
            return 'aprovado';
        }

        $boletim = $this->boletim();
        if ($boletim->contains(fn ($l) => $l['situacao'] === 'em_curso')) {
            return null;
        }

        return ($freq === null || $freq >= $freqMin) && $boletim->every(fn ($l) => $l['situacao'] === 'aprovado')
            ? 'aprovado' : 'reprovado';
    }

    public function infrequente(): bool
    {
        $p = $this->frequencia()['percentual'];

        return $p !== null && $p < (float) $this->matricula->anoLetivo->frequencia_minima;
    }
}
