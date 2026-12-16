<?php

namespace Modules\Educacao\Actions;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Motorista;
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Models\RotaAluno;
use Modules\Educacao\Models\Veiculo;

/** Regras do transporte escolar: vínculo de alunos às rotas, lotação e pendências. */
class TransporteEscolar
{
    public function vincular(Rota $rota, Matricula $matricula, ?string $pontoEmbarque = null): RotaAluno
    {
        if ($matricula->situacao !== 'cursando') {
            throw ValidationException::withMessages(['matricula_id' => 'Só alunos com matrícula ativa podem ser vinculados à rota.']);
        }
        if ($matricula->ano_letivo_id !== $rota->ano_letivo_id) {
            throw ValidationException::withMessages(['matricula_id' => 'A matrícula é de outro ano letivo.']);
        }
        if (! $rota->escolas()->whereKey($matricula->escola_id)->exists()) {
            throw ValidationException::withMessages(['matricula_id' => 'A rota não atende a escola do aluno.']);
        }
        if ($rota->alunos()->where('matricula_id', $matricula->id)->exists()) {
            throw ValidationException::withMessages(['matricula_id' => 'O aluno já está nesta rota.']);
        }
        $ocupacao = $rota->alunosAtivos()->count();
        if ($rota->veiculo && $ocupacao >= $rota->capacidade()) {
            throw ValidationException::withMessages(['matricula_id' => "Rota lotada: {$ocupacao}/{$rota->capacidade()} lugares no veículo {$rota->veiculo->placa}."]);
        }

        $vinculo = $rota->alunos()->create(['matricula_id' => $matricula->id, 'ponto_embarque' => $pontoEmbarque]);
        if (! $matricula->utiliza_transporte) {
            $matricula->update(['utiliza_transporte' => true]);
        }

        return $vinculo;
    }

    /** Matrículas ativas que declaram usar transporte e não estão em nenhuma rota. */
    public function semRota(AnoLetivo $ano, $matriculas = null)
    {
        return ($matriculas ?? Matricula::query())
            ->where('ano_letivo_id', $ano->id)->where('situacao', 'cursando')->where('utiliza_transporte', true)
            ->whereDoesntHave('rotas');
    }

    /**
     * Alertas da frota e das rotas do ano: documentação vencida, lotação, rota sem veículo/condutor.
     *
     * @return Collection<int, array{nivel: string, mensagem: string}>
     */
    public function pendencias(AnoLetivo $ano): Collection
    {
        $alertas = collect();

        foreach (Veiculo::where('ativo', true)->orderBy('placa')->get() as $v) {
            if ($v->vistoriaVencida()) {
                $alertas->push(['nivel' => 'danger', 'mensagem' => "Veículo {$v->placa}: vistoria vencida ou não informada."]);
            }
        }
        foreach (Motorista::where('ativo', true)->orderBy('nome')->get() as $m) {
            foreach ($m->pendencias() as $p) {
                $alertas->push(['nivel' => 'danger', 'mensagem' => "Condutor {$m->nome}: {$p}."]);
            }
        }
        foreach (Rota::with('veiculo')->withCount('alunosAtivos')->where('ano_letivo_id', $ano->id)->where('ativo', true)->orderBy('codigo')->get() as $r) {
            if (! $r->veiculo_id || ! $r->motorista_id) {
                $alertas->push(['nivel' => 'warning', 'mensagem' => "Rota {$r->codigo}: sem veículo ou condutor definido."]);
            } elseif ($r->alunos_ativos_count > $r->capacidade()) {
                $alertas->push(['nivel' => 'danger', 'mensagem' => "Rota {$r->codigo}: {$r->alunos_ativos_count} alunos para {$r->capacidade()} lugares."]);
            }
        }

        $sem = $this->semRota($ano)->count();
        if ($sem) {
            $alertas->push(['nivel' => 'warning', 'mensagem' => "{$sem} aluno(s) declaram usar transporte e não estão em nenhuma rota."]);
        }

        return $alertas;
    }
}
