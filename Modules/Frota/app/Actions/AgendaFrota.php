<?php

namespace Modules\Frota\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Frota\Models\Viagem;

/** Regras das viagens: datas coerentes, lotação e choque de agenda de veículo/condutor. */
class AgendaFrota
{
    /**
     * Valida e grava a viagem (nova ou existente).
     *
     * @param  array<string, mixed>  $dados
     */
    public function salvar(array $dados, ?Viagem $viagem = null): Viagem
    {
        $viagem ??= new Viagem;
        $viagem->fill($dados);
        $this->validar($viagem);
        $viagem->save();

        return $viagem;
    }

    public function validar(Viagem $v): void
    {
        $erros = [];
        $saida = Carbon::parse($v->saida_em);
        $retorno = Carbon::parse($v->retorno_previsto_em);

        if ($retorno->lte($saida)) {
            $erros['retorno_previsto_em'] = 'O retorno deve ser depois da saída.';
        }
        if ($v->km_saida !== null && $v->km_retorno !== null && $v->km_retorno < $v->km_saida) {
            $erros['km_retorno'] = 'O hodômetro de retorno é menor que o de saída.';
        }
        if ($v->situacao === 'realizada' && ($v->km_saida === null || $v->km_retorno === null)) {
            $erros['km_retorno'] = 'Informe o hodômetro de saída e de retorno para concluir a viagem.';
        }
        if ($v->veiculo && $v->passageiros && $v->passageiros > $v->veiculo->capacidade) {
            $erros['passageiros'] = "O veículo {$v->veiculo->placa} tem {$v->veiculo->capacidade} lugares.";
        }

        if ($v->situacao !== 'cancelada' && ! isset($erros['retorno_previsto_em'])) {
            foreach (['veiculo_id' => 'O veículo', 'motorista_id' => 'O condutor'] as $campo => $quem) {
                $choque = $v->{$campo} ? $this->choque($v, $campo, $saida, $retorno) : null;
                if ($choque) {
                    $erros[$campo] = "{$quem} já está na viagem para {$choque->destino} de {$choque->saida_em->format('d/m H:i')} a {$choque->retorno_previsto_em->format('d/m H:i')}.";
                }
            }
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
    }

    private function choque(Viagem $v, string $campo, Carbon $saida, Carbon $retorno): ?Viagem
    {
        return Viagem::where($campo, $v->{$campo})
            ->where('situacao', '!=', 'cancelada')
            ->when($v->exists, fn ($q) => $q->whereKeyNot($v->getKey()))
            ->where('saida_em', '<', $retorno)->where('retorno_previsto_em', '>', $saida)
            ->orderBy('saida_em')->first();
    }
}
