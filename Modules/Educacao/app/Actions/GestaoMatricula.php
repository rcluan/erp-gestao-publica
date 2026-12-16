<?php

namespace Modules\Educacao\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Support\Edu;

/**
 * Regras de matrícula da rede (usadas pelas telas, importações e testes).
 * Erros são ValidationException com a chave do campo, para aparecer no formulário.
 */
class GestaoMatricula
{
    public function matricular(array $dados): Matricula
    {
        $aluno = Aluno::findOrFail($dados['aluno_id']);
        $ano = AnoLetivo::findOrFail($dados['ano_letivo_id']);

        if ($ano->situacao === 'encerrado') {
            throw ValidationException::withMessages(['ano_letivo_id' => "O ano letivo {$ano->ano} está encerrado."]);
        }

        if ($atual = Matricula::where('aluno_id', $aluno->id)->where('ano_letivo_id', $ano->id)->where('situacao', 'cursando')->first()) {
            throw ValidationException::withMessages([
                'aluno_id' => "{$aluno->nome()} já possui matrícula ativa em {$ano->ano} ({$atual->escola->nome}, matrícula {$atual->codigo}). Use a transferência.",
            ]);
        }

        if (! empty($dados['turma_id'])) {
            $this->validarTurma(Turma::findOrFail($dados['turma_id']), $dados['escola_id'], $ano->id, $dados['serie_id']);
        }

        return Matricula::create($dados + ['data_matricula' => now()->toDateString(), 'situacao' => 'cursando']);
    }

    public function enturmar(Matricula $matricula, ?int $turmaId): Matricula
    {
        if ($turmaId) {
            $this->validarTurma(Turma::findOrFail($turmaId), $matricula->escola_id, $matricula->ano_letivo_id, $matricula->serie_id, $matricula->id);
        }

        $matricula->update(['turma_id' => $turmaId]);

        return $matricula;
    }

    /** Transferência dentro da rede: encerra a origem e cria a matrícula de destino. */
    public function transferir(Matricula $origem, array $destino, ?string $data = null): Matricula
    {
        $this->exigirCursando($origem);
        $data ??= now()->toDateString();

        return DB::transaction(function () use ($origem, $destino, $data) {
            $origem->update(['situacao' => 'transferido', 'data_saida' => $data, 'motivo_saida' => $destino['motivo'] ?? 'Transferência na rede']);

            return $this->matricular([
                'aluno_id' => $origem->aluno_id,
                'ano_letivo_id' => $origem->ano_letivo_id,
                'escola_id' => $destino['escola_id'],
                'serie_id' => $destino['serie_id'] ?? $origem->serie_id,
                'turma_id' => $destino['turma_id'] ?? null,
                'data_matricula' => $data,
                'utiliza_transporte' => $origem->utiliza_transporte,
            ]);
        });
    }

    /** Saída da rede (transferência externa, abandono, falecimento, cancelamento). */
    public function encerrar(Matricula $matricula, string $situacao, ?string $data = null, ?string $motivo = null): Matricula
    {
        $this->exigirCursando($matricula);

        if (! in_array($situacao, Edu::SITUACOES_SAIDA, true)) {
            throw ValidationException::withMessages(['situacao' => 'Situação de saída inválida.']);
        }

        $data = Carbon::parse($data ?? now());
        if ($data->lt($matricula->data_matricula)) {
            throw ValidationException::withMessages(['data_saida' => 'A data de saída não pode ser anterior à matrícula.']);
        }

        $matricula->update(['situacao' => $situacao, 'data_saida' => $data, 'motivo_saida' => $motivo]);

        return $matricula;
    }

    /**
     * Rematrícula em lote para o ano seguinte, a partir do resultado final:
     * aprovado → próxima série (pela ordem); reprovado → mesma série; aprovado na última série → concluinte.
     * Mantém a escola e não enturma (a enturmação é feita depois, por turma).
     *
     * @return array{rematriculados: int, concluintes: int, ja_matriculados: int, sem_resultado: int}
     */
    public function rematricular(AnoLetivo $origem, AnoLetivo $destino, ?int $escolaId = null): array
    {
        if ($destino->ano <= $origem->ano) {
            throw ValidationException::withMessages(['destino' => 'O ano de destino deve ser posterior ao de origem.']);
        }
        if ($destino->situacao === 'encerrado') {
            throw ValidationException::withMessages(['destino' => "O ano letivo {$destino->ano} está encerrado."]);
        }

        $r = ['rematriculados' => 0, 'concluintes' => 0, 'ja_matriculados' => 0, 'sem_resultado' => 0];
        $series = Serie::where('ativo', true)->orderBy('ordem')->get();

        DB::transaction(function () use ($origem, $destino, $escolaId, $series, &$r) {
            $matriculas = Matricula::with('serie')->where('ano_letivo_id', $origem->id)
                ->when($escolaId, fn ($q) => $q->where('escola_id', $escolaId))
                ->whereIn('situacao', ['aprovado', 'reprovado', 'cursando'])->get();

            foreach ($matriculas as $m) {
                if ($m->situacao === 'cursando') {
                    $r['sem_resultado']++;

                    continue;
                }
                if (Matricula::where('aluno_id', $m->aluno_id)->where('ano_letivo_id', $destino->id)->whereIn('situacao', ['cursando', 'aprovado', 'reprovado'])->exists()) {
                    $r['ja_matriculados']++;

                    continue;
                }
                $serie = $m->situacao === 'reprovado' ? $m->serie : $series->first(fn (Serie $s) => $s->ordem > $m->serie->ordem);
                if (! $serie) {
                    $r['concluintes']++;

                    continue;
                }

                $this->matricular([
                    'aluno_id' => $m->aluno_id, 'escola_id' => $m->escola_id, 'ano_letivo_id' => $destino->id,
                    'serie_id' => $serie->id, 'utiliza_transporte' => $m->utiliza_transporte,
                ]);
                $r['rematriculados']++;
            }
        });

        return $r;
    }

    /** Encerra o ano letivo (bloqueia lançamentos). Exige que todas as matrículas tenham situação final. */
    public function encerrarAno(AnoLetivo $ano): void
    {
        $cursando = Matricula::where('ano_letivo_id', $ano->id)->where('situacao', 'cursando')->count();
        if ($cursando) {
            throw ValidationException::withMessages(['situacao' => "Ainda há {$cursando} matrícula(s) cursando em {$ano->ano}. Feche o resultado final das turmas antes de encerrar."]);
        }
        $ano->update(['situacao' => 'encerrado']);
    }

    private function validarTurma(Turma $turma, int $escolaId, int $anoId, int $serieId, ?int $ignorarMatricula = null): void
    {
        if ($turma->escola_id !== (int) $escolaId || $turma->ano_letivo_id !== (int) $anoId || $turma->serie_id !== (int) $serieId) {
            throw ValidationException::withMessages(['turma_id' => 'A turma não pertence à escola, ano letivo e série da matrícula.']);
        }

        $ocupadas = $turma->matriculasAtivas()->when($ignorarMatricula, fn ($q) => $q->whereKeyNot($ignorarMatricula))->count();
        if ($ocupadas >= $turma->vagas) {
            throw ValidationException::withMessages(['turma_id' => "A turma {$turma->nome} não tem vagas ({$ocupadas}/{$turma->vagas})."]);
        }
    }

    private function exigirCursando(Matricula $m): void
    {
        if ($m->situacao !== 'cursando') {
            throw ValidationException::withMessages(['situacao' => "A matrícula {$m->codigo} não está ativa ({$m->situacaoNome()})."]);
        }
    }
}
