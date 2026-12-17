<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use App\Models\DocumentoEmitido;
use App\Models\Pessoa;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\AssistenciaSocial\Filament\Resources\Atendimentos\Pages\CreateAtendimento;
use Modules\AssistenciaSocial\Filament\Resources\Prontuarios\Pages\CreateProntuario;
use Modules\AssistenciaSocial\Models\AcessoProntuario;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\Encaminhamento;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Territorio;
use OwenIt\Auditing\Models\Audit;

class ProntuarioSuasTest extends SocialTestCase
{
    public function test_prontuario_numera_por_ano_e_sincroniza_membros(): void
    {
        $f1 = $this->familia('Ana');
        $f2 = $this->familia('Bia');

        $p1 = Prontuario::create(['familia_id' => $f1->id, 'unidade_id' => $this->cras->id, 'aberto_em' => '2027-03-01', 'forma_ingresso' => 'busca_ativa']);
        $p2 = Prontuario::create(['familia_id' => $f2->id, 'unidade_id' => $this->cras->id, 'aberto_em' => '2027-04-01', 'forma_ingresso' => 'busca_ativa']);

        $this->assertSame('0001/2027', $p1->numero);
        $this->assertSame('0002/2027', $p2->numero);
        $this->assertSame(2, $p1->membros()->count());

        // Entrou um membro e saiu outro no cadastro único
        $novo = Pessoa::create(['nome' => 'Bebê', 'familia_id' => $f1->id, 'parentesco' => 'neto']);
        Pessoa::where('nome', 'Filho de Ana')->update(['familia_id' => null]);
        $p1->sincronizarMembros();

        $this->assertTrue($p1->membros()->where('pessoa_id', $novo->id)->value('ativo'));
        $this->assertSame(1, $p1->membros()->where('ativo', false)->count());
        $this->expectException(QueryException::class); // um prontuário por família
        Prontuario::create(['familia_id' => $f1->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'busca_ativa']);
    }

    public function test_territorio_sugere_unidade_sem_considerar_acento(): void
    {
        Territorio::create(['unidade_id' => $this->cras->id, 'nome' => 'Centro', 'localidades' => ['Centro', 'São Miguel']]);

        $this->assertSame($this->cras->id, Territorio::unidadeDaLocalidade('sao miguel'));
        $this->assertNull(Territorio::unidadeDaLocalidade('Pimenta'));
        $this->assertNull(Territorio::unidadeDaLocalidade('São Miguel', 'creas'));
    }

    public function test_relato_cifrado_fora_da_auditoria_e_restrito_a_unidade(): void
    {
        $familia = $this->familia();
        $p = Prontuario::create(['familia_id' => $familia->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'demanda_espontanea']);
        $tecCras = $this->usuario('tecnico_suas', $this->cras);
        $tecCreas = $this->usuario('tecnico_suas', $this->creas, 'Psicóloga');
        $recepcao = $this->usuario('recepcao_suas', $this->cras, 'Recepção');

        $a = Atendimento::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $familia->responsavel_id, 'user_id' => $tecCreas->id,
            'tipo' => 'particularizado', 'forma' => 'presencial', 'servico' => 'paefi', 'descricao' => 'Relato sigiloso do CREAS']);

        // Ligado à família e ao prontuário automaticamente
        $this->assertSame($familia->id, $a->familia_id);
        $this->assertSame($p->id, $a->prontuario_id);

        // Cifrado no banco e ausente da trilha de auditoria
        $bruto = DB::table('soc_atendimentos')->where('id', $a->id)->value('descricao');
        $this->assertStringNotContainsString('sigiloso', $bruto);
        $this->assertSame('Relato sigiloso do CREAS', $a->fresh()->descricao);
        $audit = Audit::where('auditable_type', $a->getMorphClass())->where('auditable_id', $a->id)->first();
        $this->assertArrayNotHasKey('descricao', $audit->new_values);

        $this->assertTrue($a->relatoVisivelPara($tecCreas));
        $this->assertFalse($a->relatoVisivelPara($tecCras)); // outra unidade
        $this->assertFalse($a->relatoVisivelPara($recepcao)); // sem permissão de prontuário
        $this->assertFalse($a->relatoVisivelPara($this->usuario('gestor_suas', $this->cras, 'Gestão'))); // rede toda, mas sem ler relatos
    }

    public function test_escopo_por_unidade_e_registro_de_acesso(): void
    {
        $familia = $this->familia();
        $p = Prontuario::create(['familia_id' => $familia->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'demanda_espontanea']);
        $tecCras = $this->usuario('tecnico_suas', $this->cras);
        $tecCreas = $this->usuario('tecnico_suas', $this->creas, 'Psicóloga');
        $recepcao = $this->usuario('recepcao_suas', $this->cras, 'Recepção');
        tenancy()->end();

        $this->actingAs($tecCras)->get("http://suas.localhost/app/social/prontuarios/{$p->id}")->assertOk()->assertSee($p->numero);
        $this->actingAs($tecCras)->get("http://suas.localhost/social/documentos/prontuario/{$p->id}")->assertOk();
        $this->flushSession(); // AuthenticateSession guarda o hash da senha do usuário anterior
        $this->actingAs($tecCreas)->get("http://suas.localhost/app/social/prontuarios/{$p->id}")->assertNotFound();
        $this->actingAs($tecCreas)->get("http://suas.localhost/social/documentos/prontuario/{$p->id}")->assertNotFound();
        $this->flushSession();
        $this->actingAs($recepcao)->get('http://suas.localhost/app/social/prontuarios')->assertForbidden();
        $this->actingAs($recepcao)->get('http://suas.localhost/app/social/atendimentos/create')->assertOk();

        tenancy()->initialize($this->tenant);
        $this->assertEqualsCanonicalizing(['visualizar', 'imprimir'], AcessoProntuario::where('user_id', $tecCras->id)->pluck('acao')->all());
        $this->assertSame(0, AcessoProntuario::where('user_id', $tecCreas->id)->count());
    }

    public function test_abrir_prontuario_e_registrar_atendimento_com_encaminhamento_pelo_painel(): void
    {
        Territorio::create(['unidade_id' => $this->cras->id, 'nome' => 'Centro', 'localidades' => ['Centro']]);
        $familia = $this->familia();

        Livewire::test(CreateProntuario::class)
            ->fillForm(['familia_id' => $familia->id])
            ->assertSchemaStateSet(['unidade_id' => $this->cras->id]) // sugerida pelo território
            ->fillForm(['forma_ingresso' => 'busca_ativa', 'vulnerabilidades' => ['extrema_pobreza'], 'moradia.tipo' => 'cedido'])
            ->call('create')->assertHasNoFormErrors();
        $p = Prontuario::firstOrFail();
        $this->assertSame(['extrema_pobreza'], $p->vulnerabilidades);
        $this->assertSame('cedido', $p->moradia['tipo']);

        Livewire::withQueryParams(['pessoa' => $familia->responsavel_id])->test(CreateAtendimento::class)
            ->assertSchemaStateSet(['pessoa_id' => $familia->responsavel_id])
            ->fillForm(['unidade_id' => $this->cras->id, 'tipo' => 'particularizado', 'forma' => 'presencial', 'servico' => 'paif',
                'demandas' => ['documentacao'], 'descricao' => 'Precisa de 2ª via da certidão.',
                'encaminhamentos' => [['area' => 'documentacao', 'destino' => 'Cartório do 1º Ofício', 'motivo' => '2ª via de certidão de nascimento', 'prazo_retorno' => '2027-01-30']]])
            ->call('create')->assertHasNoFormErrors();

        $e = Encaminhamento::firstOrFail();
        $this->assertSame($familia->responsavel_id, $e->pessoa_id);
        $this->assertSame($this->cras->id, $e->unidade_id);
        $this->assertSame($familia->id, $e->familia_id);
        $this->assertSame('aguardando', $e->situacao);
        $this->assertSame(1, $p->atendimentos()->count());

        // Serviço do CREAS não é aceito num CRAS
        Livewire::test(CreateAtendimento::class)
            ->fillForm(['pessoa_id' => $familia->responsavel_id, 'unidade_id' => $this->cras->id, 'tipo' => 'acolhida', 'forma' => 'presencial', 'servico' => 'paefi'])
            ->call('create')->assertHasFormErrors(['servico']);

        // Ofício de encaminhamento é documento verificável
        tenancy()->end();
        $this->actingAs($this->admin)->get("http://suas.localhost/social/documentos/encaminhamento/{$e->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        tenancy()->initialize($this->tenant);
        $this->assertSame(1, DocumentoEmitido::where('tipo', 'encaminhamento')->count());
    }

    public function test_paginas_do_modulo_abrem(): void
    {
        $familia = $this->familia();
        $p = Prontuario::create(['familia_id' => $familia->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'demanda_espontanea']);
        $a = Atendimento::create(['unidade_id' => $this->cras->id, 'pessoa_id' => $familia->responsavel_id, 'tipo' => 'acolhida', 'forma' => 'presencial', 'servico' => 'paif', 'descricao' => 'x']);
        $e = Encaminhamento::create(['atendimento_id' => $a->id, 'area' => 'saude', 'destino' => 'UBS', 'motivo' => 'Consulta']);
        tenancy()->end();

        foreach ([
            '/app', '/app/social/prontuarios', '/app/social/prontuarios/create', "/app/social/prontuarios/{$p->id}", "/app/social/prontuarios/{$p->id}/edit",
            '/app/social/atendimentos', '/app/social/atendimentos/create', "/app/social/atendimentos/{$a->id}/edit",
            '/app/social/encaminhamentos', '/app/social/encaminhamentos/create', "/app/social/encaminhamentos/{$e->id}/edit",
            '/app/social/visitas', '/app/social/visitas/create', '/app/social/atividades-coletivas', '/app/social/territorios',
        ] as $url) {
            $this->actingAs($this->admin)->get("http://suas.localhost{$url}")->assertOk();
        }
    }
}
