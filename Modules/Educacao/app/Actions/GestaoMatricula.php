<?php

namespace Modules\Educacao\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;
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
