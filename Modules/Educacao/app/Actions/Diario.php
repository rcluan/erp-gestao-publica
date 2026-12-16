<?php

namespace Modules\Educacao\Actions;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\Aula;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Nota;
use Modules\Educacao\Models\Periodo;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Services\Rendimento;

/** Lançamentos do diário de classe (frequência e notas) com as regras de permissão e calendário. */
class Diario
{
    /** Alunos que devem constar no diário da data: cursando e enturmados até a data. */
    public function alunosDaTurma(Turma $turma, ?string $data = null)
    {
        $data ??= now()->toDateString();

        return Matricula::with('aluno.pessoa')
            ->where('turma_id', $turma->id)->where('situacao', 'cursando')
            ->where(fn ($q) => $q->whereNull('data_enturmacao')->orWhereDate('data_enturmacao', '<=', $data))
            ->get()->sortBy(fn (Matricula $m) => mb_strtolower($m->aluno->nome()))->values();
    }

    /**
     * Registra (ou atualiza) a aula do dia e a frequência.
     *
     * @param  array<int, bool>  $presencas  matricula_id => presente
     * @param  array<int, bool>  $justificadas  matricula_id => falta justificada
     */
    public function registrarAula(User $user, Turma $turma, ?int $componenteId, string $data, array $presencas, array $justificadas = [], int $quantidade = 1, ?string $conteudo = null): Aula
    {
        $this->autorizar($user, $turma, $componenteId);
        $dia = Carbon::parse($data);
        $ano = $turma->anoLetivo;

        if ($ano->situacao === 'encerrado') {
            throw ValidationException::withMessages(['data' => "O ano letivo {$ano->ano} está encerrado."]);
        }
        if ($dia->lt($ano->inicio) || $dia->gt($ano->fim)) {
            throw ValidationException::withMessages(['data' => "A data está fora do ano letivo ({$ano->inicio->format('d/m/Y')} a {$ano->fim->format('d/m/Y')})."]);
        }
        if ($dia->isFuture()) {
            throw ValidationException::withMessages(['data' => 'Não é possível lançar frequência de data futura.']);
        }

        $validos = $this->alunosDaTurma($turma, $dia->toDateString())->pluck('id')->all();

        return DB::transaction(function () use ($user, $turma, $componenteId, $dia, $presencas, $justificadas, $quantidade, $conteudo, $validos) {
            $aula = Aula::query()->where('turma_id', $turma->id)->whereDate('data', $dia)
                ->when($componenteId, fn ($q) => $q->where('componente_id', $componenteId), fn ($q) => $q->whereNull('componente_id'))
                ->first() ?? new Aula(['turma_id' => $turma->id, 'componente_id' => $componenteId, 'data' => $dia]);

            $aula->fill(['quantidade' => max(1, $quantidade), 'conteudo' => $conteudo, 'user_id' => $user->id])->save();

            foreach ($validos as $matriculaId) {
                $aula->frequencias()->updateOrCreate(['matricula_id' => $matriculaId], [
                    'presente' => (bool) ($presencas[$matriculaId] ?? true),
                    'justificada' => ! ($presencas[$matriculaId] ?? true) && (bool) ($justificadas[$matriculaId] ?? false),
                ]);
            }

            return $aula;
        });
    }

    /**
     * Lança notas (ou pareceres) de um componente em um período.
     *
     * @param  array<int, array{nota?: ?float, parecer?: ?string}>  $lancamentos  matricula_id => valores
     */
    public function lancarNotas(User $user, Turma $turma, ?int $componenteId, Periodo $periodo, array $lancamentos): int
    {
        $this->autorizar($user, $turma, $componenteId);

        if ($periodo->ano_letivo_id !== $turma->ano_letivo_id) {
            throw ValidationException::withMessages(['periodo_id' => 'O período não pertence ao ano letivo da turma.']);
        }
        if ($turma->anoLetivo->situacao === 'encerrado') {
            throw ValidationException::withMessages(['periodo_id' => 'O ano letivo está encerrado.']);
        }

        $conceitual = $turma->serie->avaliacao_conceitual;
        $validos = Matricula::where('turma_id', $turma->id)->where('situacao', 'cursando')->pluck('id')->all();
        $total = 0;

        DB::transaction(function () use ($lancamentos, $validos, $conceitual, $componenteId, $periodo, $user, &$total) {
            foreach ($lancamentos as $matriculaId => $valores) {
                if (! in_array((int) $matriculaId, $validos, true)) {
                    continue;
                }

                $nota = $valores['nota'] ?? null;
                if (! $conceitual && $nota !== null && $nota !== '' && ($nota < 0 || $nota > 10)) {
                    throw ValidationException::withMessages(['notas' => 'As notas devem estar entre 0 e 10.']);
                }

                Nota::query()->updateOrCreate(
                    ['matricula_id' => $matriculaId, 'componente_id' => $componenteId, 'periodo_id' => $periodo->id],
                    ['nota' => $conceitual || $nota === '' ? null : $nota, 'parecer' => $valores['parecer'] ?? null, 'user_id' => $user->id],
                );
                $total++;
            }
        });

        return $total;
    }

    /**
     * Fecha o resultado final da turma: matrículas cursando com todas as notas lançadas
     * passam a aprovado/reprovado; as demais ficam pendentes.
     *
     * @return array{aprovado: int, reprovado: int, pendente: int}
     */
    public function fecharResultado(Turma $turma): array
    {
        $contagem = ['aprovado' => 0, 'reprovado' => 0, 'pendente' => 0];

        DB::transaction(function () use ($turma, &$contagem) {
            foreach (Matricula::where('turma_id', $turma->id)->where('situacao', 'cursando')->get() as $m) {
                $resultado = Rendimento::de($m)->resultadoFinal();
                if ($resultado === null) {
                    $contagem['pendente']++;

                    continue;
                }
                $m->update(['situacao' => $resultado]);
                $contagem[$resultado]++;
            }
        });

        return $contagem;
    }

    public function autorizar(User $user, Turma $turma, ?int $componenteId): void
    {
        if ($user->can('edu.diario.todas') && Turma::visiveisPara($user)->whereKey($turma->id)->exists()) {
            return;
        }

        $atribuido = $user->can('edu.diario.lancar') && $turma->professores()->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('componente_id')->when($componenteId, fn ($q) => $q->orWhere('componente_id', $componenteId)))
            ->exists();

        if (! $atribuido) {
            throw ValidationException::withMessages(['turma_id' => 'Você não está atribuído(a) a esta turma/componente.']);
        }
    }
}
