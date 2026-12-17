<?php

namespace Modules\AssistenciaSocial\Actions;

use App\Models\Familia;
use App\Models\Unidade;
use App\Support\Modulos\Modulos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Visita;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Models\Viagem;

/** Agenda e registro de visitas domiciliares, com pedido de veículo à agenda da Frota. */
class VisitasDomiciliares
{
    /** Duração padrão reservada no veículo quando não informada. */
    public const HORAS_VEICULO = 2;

    public function __construct(private AgendaFrota $agenda) {}

    /** Veículo só pode ser pedido quando o órgão usa a agenda de viagens da Frota. */
    public static function podeSolicitarVeiculo(): bool
    {
        return Modulos::habilitado('frota.rotas');
    }

    /**
     * @param  array{unidade_id: int, familia_id: int, prevista_para: mixed, objetivo: string}  $dados
     * @param  array<int>  $tecnicos
     */
    public function agendar(array $dados, array $tecnicos = [], bool $solicitarVeiculo = false, ?int $horas = null): Visita
    {
        return DB::transaction(function () use ($dados, $tecnicos, $solicitarVeiculo, $horas) {
            $visita = Visita::create($dados);
            $visita->tecnicos()->sync($tecnicos);
            if ($solicitarVeiculo) {
                $this->solicitarVeiculo($visita, $horas);
            }

            return $visita;
        });
    }

    /** Cria a viagem "a definir" (sem veículo/condutor) na agenda da Frota; o setor de frota escala depois. */
    public function solicitarVeiculo(Visita $visita, ?int $horas = null): Viagem
    {
        if (! static::podeSolicitarVeiculo()) {
            throw ValidationException::withMessages(['solicitar_veiculo' => 'A agenda de viagens da Frota não está habilitada para este órgão.']);
        }
        if ($visita->viagem_id) {
            return $visita->viagem;
        }

        $familia = Familia::with(['endereco', 'responsavel'])->find($visita->familia_id);
        $endereco = $familia?->endereco;
        $viagem = $this->agenda->salvar([
            'finalidade' => 'social',
            'unidade_id' => $visita->unidade_id,
            'motivo' => "Visita domiciliar — {$familia?->rotulo()}",
            'origem' => Unidade::find($visita->unidade_id)?->nome ?? 'Sede',
            'destino' => $endereco ? trim(collect([$endereco->logradouro, $endereco->numero, $endereco->bairro])->filter()->join(', ')) ?: 'Endereço da família' : 'Endereço da família',
            'saida_em' => $visita->prevista_para,
            'retorno_previsto_em' => $visita->prevista_para->copy()->addHours($horas ?: self::HORAS_VEICULO),
            'passageiros' => max(1, $visita->tecnicos()->count()),
            'situacao' => 'agendada',
        ]);
        $visita->update(['viagem_id' => $viagem->id]);

        return $viagem;
    }

    /** Registra a visita realizada como atendimento do(a) responsável (ou de quem foi atendido). */
    public function realizar(Visita $visita, array $dados): Atendimento
    {
        if ($visita->situacao !== 'agendada') {
            throw ValidationException::withMessages(['situacao' => 'Somente visitas agendadas podem ser registradas.']);
        }

        return DB::transaction(function () use ($visita, $dados) {
            $atendimento = Atendimento::create([
                'unidade_id' => $visita->unidade_id,
                'pessoa_id' => $dados['pessoa_id'] ?? $visita->familia->responsavel_id,
                'data' => $dados['data'] ?? $visita->prevista_para,
                'tipo' => $dados['tipo'] ?? 'particularizado',
                'forma' => 'visita_domiciliar',
                'servico' => $dados['servico'],
                'demandas' => $dados['demandas'] ?? [],
                'descricao' => $dados['descricao'] ?? null,
            ]);
            $visita->update(['situacao' => 'realizada', 'atendimento_id' => $atendimento->id]);

            return $atendimento;
        });
    }

    /** Família ausente / recusa: registra o motivo e libera o veículo ainda não usado. */
    public function encerrar(Visita $visita, string $situacao, ?string $motivo = null): void
    {
        $visita->update(['situacao' => $situacao, 'motivo_nao_realizacao' => $motivo]);
        if ($situacao === 'cancelada' && $visita->viagem && $visita->viagem->situacao === 'agendada') {
            $visita->viagem->update(['situacao' => 'cancelada']);
        }
    }
}
