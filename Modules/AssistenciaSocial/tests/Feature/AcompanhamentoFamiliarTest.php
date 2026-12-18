<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\AssistenciaSocial\Filament\Resources\Acompanhamentos\Pages\CreateAcompanhamento;
use Modules\AssistenciaSocial\Models\Acompanhamento;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Violacao;
use Modules\AssistenciaSocial\Support\Suas;

class AcompanhamentoFamiliarTest extends SocialTestCase
{
    private function prontuario(): Prontuario
    {
        return Prontuario::create(['familia_id' => $this->familia()->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'busca_ativa']);
    }

    public function test_plano_pelo_painel_e_evolucao_automatica(): void
    {
        $p = $this->prontuario();

        Livewire::withQueryParams(['prontuario' => $p->id])->test(CreateAcompanhamento::class)
            ->assertSchemaStateSet(['prontuario_id' => $p->id, 'servico' => 'paif'])
            ->fillForm(['unidade_id' => $this->cras->id, 'objetivos' => 'Superar a insegurança alimentar.',
                'acoes' => [['descricao' => 'Atualizar o CadÚnico', 'responsavel' => 'familia', 'situacao' => 'pendente']]])
            ->call('create')->assertHasNoFormErrors();

        $a = Acompanhamento::firstOrFail();
        $this->assertSame(1, $a->acoes()->count());

        $evolucao = Atendimento::create(['unidade_id' => $this->cras->id, 'pessoa_id' => $p->familia->responsavel_id, 'tipo' => 'acompanhamento', 'forma' => 'presencial', 'servico' => 'paif']);
        $outro = Atendimento::create(['unidade_id' => $this->cras->id, 'pessoa_id' => $p->familia->responsavel_id, 'tipo' => 'orientacao', 'forma' => 'presencial', 'servico' => 'paif']);
        $this->assertSame($a->id, $evolucao->acompanhamento_id);
        $this->assertNull($outro->acompanhamento_id);

        // Um acompanhamento em andamento por família e serviço
        Livewire::test(CreateAcompanhamento::class)
            ->fillForm(['prontuario_id' => $p->id, 'unidade_id' => $this->cras->id, 'servico' => 'paif', 'objetivos' => 'Duplicado'])
            ->call('create')->assertHasFormErrors(['prontuario_id']);

        $a->desligar('superacao', 'Objetivos alcançados.');
        $this->assertSame('desligado', $a->fresh()->situacao);
        $depois = Atendimento::create(['unidade_id' => $this->cras->id, 'pessoa_id' => $p->familia->responsavel_id, 'tipo' => 'acompanhamento', 'forma' => 'presencial', 'servico' => 'paif']);
        $this->assertNull($depois->acompanhamento_id);
        // Depois do desligamento pode reabrir
        Acompanhamento::create(['prontuario_id' => $p->id, 'unidade_id' => $this->cras->id, 'servico' => 'paif', 'objetivos' => 'Novo ciclo']);
        $this->assertSame(2, Acompanhamento::count());
    }

    public function test_creas_ve_o_prontuario_da_familia_que_acompanha(): void
    {
        $p = $this->prontuario();
        $tecCreas = $this->usuario('tecnico_suas', $this->creas, 'Psicóloga');

        $this->assertFalse($p->visivelPara($tecCreas));
        $paefi = Acompanhamento::create(['prontuario_id' => $p->id, 'unidade_id' => $this->creas->id, 'servico' => 'paefi', 'objetivos' => 'Proteção']);
        $this->assertTrue($p->visivelPara($tecCreas));

        $paefi->desligar('superacao');
        $this->assertFalse($p->visivelPara($tecCreas));

        $this->expectException(ValidationException::class);
        $paefi->update(['situacao' => 'em_andamento']);
        Acompanhamento::create(['prontuario_id' => $p->id, 'unidade_id' => $this->creas->id, 'servico' => 'paefi', 'objetivos' => 'Outro']);
    }

    public function test_violacao_cifrada_e_publico_prioritario(): void
    {
        $familia = $this->familia();
        $crianca = $familia->membros()->where('parentesco', 'filho')->first();
        $v = Violacao::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $crianca->id, 'tipos' => ['negligencia_abandono'],
            'data_conhecimento' => today(), 'origem' => 'conselho_tutelar', 'descricao' => 'Relato da notificação']);

        $this->assertSame($familia->id, $v->familia_id);
        $this->assertStringNotContainsString('notificação', DB::table('soc_violacoes')->value('descricao'));
        $this->assertSame(['Criança/adolescente'], Suas::publicoDaPessoa($crianca));
        $this->assertFalse($v->relatoVisivelPara($this->usuario('tecnico_suas', $this->cras)));
        $this->assertTrue($v->relatoVisivelPara($this->usuario('tecnico_suas', $this->creas, 'Psicóloga')));
    }

    public function test_medida_socioeducativa_inicia_prazo_e_pia(): void
    {
        $adolescente = $this->familia()->membros()->where('parentesco', 'filho')->first();
        $m = MedidaSocioeducativa::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $adolescente->id, 'tipo' => 'la', 'determinada_em' => today()->subMonth(), 'prazo_meses' => 6]);
        $this->assertSame('aguardando', $m->situacao);
        $this->assertNull($m->terminoPrevisto());

        $m->update(['inicio' => today()->subDays(20)]);
        $this->assertSame('em_cumprimento', $m->situacao);
        $this->assertTrue($m->terminoPrevisto()->eq(today()->subDays(20)->addMonths(6)));
        $this->assertTrue($m->piaAtrasado());

        $m->update(['pia_em' => today()]);
        $this->assertFalse($m->piaAtrasado());
    }

    public function test_paginas_do_incremento_abrem(): void
    {
        $p = $this->prontuario();
        $a = Acompanhamento::create(['prontuario_id' => $p->id, 'unidade_id' => $this->cras->id, 'servico' => 'paif', 'objetivos' => 'Teste']);
        Violacao::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $p->familia->responsavel_id, 'tipos' => ['violencia_fisica'], 'data_conhecimento' => today(), 'origem' => 'delegacia']);
        MedidaSocioeducativa::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $p->familia->responsavel_id, 'tipo' => 'psc', 'determinada_em' => today(), 'prazo_meses' => 3]);
        tenancy()->end();

        foreach (['/app/social/acompanhamentos', '/app/social/acompanhamentos/create', "/app/social/acompanhamentos/{$a->id}/edit",
            '/app/social/violacoes', '/app/social/medidas-socioeducativas', "/app/social/prontuarios/{$p->id}", "/social/documentos/prontuario/{$p->id}"] as $url) {
            $this->actingAs($this->admin)->get("http://suas.localhost{$url}")->assertOk();
        }
    }
}
