<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\VisitasDomiciliares;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\Frota\Models\Viagem;

class VisitasDomiciliaresTest extends SocialTestCase
{
    public function test_agenda_com_veiculo_registra_e_cancela(): void
    {
        $familia = $this->familia();
        $tec = $this->usuario('tecnico_suas', $this->cras);
        $acao = app(VisitasDomiciliares::class);

        $visita = $acao->agendar(['unidade_id' => $this->cras->id, 'familia_id' => $familia->id, 'prevista_para' => now()->addDay()->setTime(9, 0), 'objetivo' => 'Acompanhamento'],
            [$tec->id, $this->admin->id], solicitarVeiculo: true, horas: 3);

        $viagem = Viagem::findOrFail($visita->viagem_id);
        $this->assertSame('social', $viagem->finalidade);
        $this->assertSame(2, $viagem->passageiros);
        $this->assertNull($viagem->veiculo_id); // a frota escala depois
        $this->assertEquals(3, $viagem->saida_em->diffInHours($viagem->retorno_previsto_em));
        $this->assertStringContainsString('Rua A', $viagem->destino);

        $atendimento = $acao->realizar($visita, ['servico' => 'paif', 'descricao' => 'Casa organizada.']);
        $this->assertSame('visita_domiciliar', $atendimento->forma);
        $this->assertSame($familia->responsavel_id, $atendimento->pessoa_id);
        $this->assertSame('realizada', $visita->fresh()->situacao);

        $this->expectException(ValidationException::class);
        $acao->realizar($visita->fresh(), ['servico' => 'paif']);
    }

    public function test_cancelar_libera_o_veiculo(): void
    {
        $acao = app(VisitasDomiciliares::class);
        $visita = $acao->agendar(['unidade_id' => $this->cras->id, 'familia_id' => $this->familia()->id, 'prevista_para' => now()->addDay(), 'objetivo' => 'Busca ativa'], [], true);

        $acao->encerrar($visita, 'cancelada');

        $this->assertSame('cancelada', $visita->fresh()->situacao);
        $this->assertSame('cancelada', Viagem::find($visita->viagem_id)->situacao);
        $this->assertSame(0, Atendimento::count());
    }
}
