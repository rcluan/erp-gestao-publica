<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Actions\VisitasDomiciliares;

class VisitaSemFrotaTest extends SocialTestCase
{
    protected function licencas(): array
    {
        return ['assistencia-social'];
    }

    public function test_sem_frota_nao_pede_veiculo(): void
    {
        $this->assertFalse(VisitasDomiciliares::podeSolicitarVeiculo());

        $this->expectException(ValidationException::class);
        app(VisitasDomiciliares::class)->agendar(['unidade_id' => $this->cras->id, 'familia_id' => $this->familia()->id, 'prevista_para' => now()->addDay(), 'objetivo' => 'Visita'], [], true);
    }
}
