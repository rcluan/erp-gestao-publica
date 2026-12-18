<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use App\Models\DocumentoEmitido;
use App\Models\Pessoa;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\AssistenciaSocial\Actions\AndamentoBeneficio;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\BeneficioResource;
use Modules\AssistenciaSocial\Filament\Resources\Beneficios\Pages\ManageBeneficios;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\TipoBeneficio;

class BeneficiosTest extends SocialTestCase
{
    private Pessoa $requerente;

    private function tipo(array $dados = []): TipoBeneficio
    {
        return TipoBeneficio::create([
            'nome' => 'Cesta básica', 'modalidade' => 'vulnerabilidade', 'forma' => 'bem', 'valor_maximo' => 200,
            'limite_por_familia' => 2, 'periodo_meses' => 12, ...$dados,
        ]);
    }

    private function pedido(?TipoBeneficio $tipo = null, array $dados = []): Beneficio
    {
        $this->requerente ??= $this->familia()->responsavel;

        return Beneficio::create([
            'tipo_id' => ($tipo ?? $this->tipo())->id, 'unidade_id' => $this->cras->id, 'pessoa_id' => $this->requerente->id,
            'motivo' => 'Família sem renda.', 'item' => 'Cesta básica', 'quantidade' => 1, ...$dados,
        ]);
    }

    private function noOrgao(string $url): string
    {
        $u = parse_url($url);

        return 'http://suas.localhost'.($u['path'] ?? '/').(isset($u['query']) ? '?'.$u['query'] : '');
    }

    private function erros(callable $acao): array
    {
        try {
            $acao();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Era esperada uma ValidationException.');
    }

    /** Leva o pedido até a concessão com um parecer favorável. */
    private function ate_deferido(Beneficio $b, $tecnica, $coord): Beneficio
    {
        $a = app(AndamentoBeneficio::class);
        $a->parecer($b, $tecnica, 'favoravel', 'Enquadra-se nos critérios.');

        return $a->deferir($b->fresh(), $coord, ['valor_concedido' => 150]);
    }

    public function test_fluxo_completo_ate_o_recibo_verificavel(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $coord = $this->usuario('coordenacao_suas', $this->cras, 'Coordenadora');
        $a = app(AndamentoBeneficio::class);
        $b = $this->pedido();

        $this->assertSame('solicitado', $b->situacao);
        $this->assertSame($this->requerente->familia_id, $b->familia_id);
        $this->assertSame('Família sem renda.', $b->fresh()->motivo);
        // Motivo e parecer são cifrados no banco e ficam fora da auditoria
        $this->assertNotSame('Família sem renda.', \DB::table('soc_beneficios')->where('id', $b->id)->value('motivo'));

        $a->parecer($b, $tecnica, 'favoravel', 'Família em insegurança alimentar.');
        $b->refresh();
        $this->assertSame('com_parecer', $b->situacao);
        $this->assertSame($tecnica->id, $b->parecer_por);
        $this->assertNotNull($b->parecer_em);

        $a->deferir($b, $coord, ['valor_concedido' => 150, 'item' => 'Cesta básica grande', 'quantidade' => 2]);
        $b->refresh();
        $this->assertSame('deferido', $b->situacao);
        $this->assertSame($coord->id, $b->decidido_por);
        $this->assertSame('150.00', $b->valor_concedido);
        $this->assertSame('Cesta básica grande', $b->item);

        $a->entregar($b, $tecnica, ['entregue_em' => today()->toDateString(), 'recebedor_nome' => 'Maria Souza', 'recebedor_documento' => '123.456.789-09']);
        $b->refresh();
        $this->assertSame('entregue', $b->situacao);
        $this->assertSame('Maria Souza', $b->recebedor_nome);

        // Recibo em PDF registrado para verificação pública
        $this->flushSession();
        $this->actingAs($tecnica);
        $res = $this->get($this->noOrgao(route('social.documento', ['tipo' => 'beneficio-recibo', 'id' => $b->id])));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $doc = DocumentoEmitido::where('tipo', 'beneficio-recibo')->first();
        $this->assertNotNull($doc);
        $this->assertNotNull($doc->hash);
        $this->assertStringNotContainsString('Maria Souza', json_encode($doc->resumo));
    }

    public function test_recibo_so_depois_da_entrega(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $b = $this->pedido();
        $this->flushSession();
        $this->actingAs($tecnica);

        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'beneficio-recibo', 'id' => $b->id])))->assertNotFound();
    }

    public function test_regras_da_solicitacao(): void
    {
        $familia = $this->familia();
        $this->requerente = $familia->responsavel;

        // Bem exige item; teto do tipo; pecuniário exige valor
        $e = $this->erros(fn () => $this->pedido($this->tipo(), ['item' => null]));
        $this->assertArrayHasKey('item', $e);

        $e = $this->erros(fn () => $this->pedido($this->tipo(['nome' => 'Outra']), ['valor_solicitado' => 250]));
        $this->assertStringContainsString('R$ 200,00', $e['valor_solicitado'][0]);

        $aluguel = $this->tipo(['nome' => 'Aluguel', 'forma' => 'pecuniario', 'valor_maximo' => 600]);
        $e = $this->erros(fn () => $this->pedido($aluguel, ['item' => null, 'valor_solicitado' => null]));
        $this->assertArrayHasKey('valor_solicitado', $e);
        $this->assertSame(0, Beneficio::count());

        $ok = $this->pedido($aluguel, ['item' => null, 'valor_solicitado' => 500]);
        $this->assertSame('500.00', $ok->fresh()->valor_solicitado);

        // Tipo desativado não aceita pedidos novos
        $aluguel->update(['ativo' => false]);
        $e = $this->erros(fn () => $this->pedido($aluguel, ['item' => null, 'valor_solicitado' => 100]));
        $this->assertArrayHasKey('tipo_id', $e);
    }

    public function test_limite_por_familia_no_periodo(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $coord = $this->usuario('coordenacao_suas', $this->cras, 'Coordenadora');
        $tipo = $this->tipo(['limite_por_familia' => 1]);

        $primeiro = $this->pedido($tipo);
        $segundo = $this->pedido($tipo); // ainda nada concedido: o pedido é aceito
        $this->ate_deferido($primeiro, $tecnica, $coord);

        // Novo pedido da mesma família esbarra no limite; o segundo, já aberto, não pode ser deferido
        $e = $this->erros(fn () => $this->pedido($tipo));
        $this->assertStringContainsString('limite de 1 concessão', $e['tipo_id'][0]);

        app(AndamentoBeneficio::class)->parecer($segundo, $tecnica, 'favoravel', 'ok');
        $e = $this->erros(fn () => app(AndamentoBeneficio::class)->deferir($segundo->fresh(), $coord, ['valor_concedido' => 100]));
        $this->assertArrayHasKey('valor_concedido', $e);
        $this->assertSame('com_parecer', $segundo->fresh()->situacao);

        // Outra família não é afetada; e a concessão fora do período deixa de contar
        $outra = Pessoa::create(['nome' => 'Sem família', 'data_nascimento' => '1990-01-01']);
        $this->assertNotNull($this->pedido($tipo, ['pessoa_id' => $outra->id]));
        $primeiro->update(['decidido_em' => today()->subMonths(13)]);
        $this->assertNotNull($this->pedido($tipo));
    }

    public function test_fluxo_exige_parecer_e_respeita_o_resultado(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $coord = $this->usuario('coordenacao_suas', $this->cras, 'Coordenadora');
        $a = app(AndamentoBeneficio::class);
        $b = $this->pedido();

        // Sem parecer não há concessão nem entrega
        $this->assertArrayHasKey('situacao', $this->erros(fn () => $a->deferir($b, $coord, ['valor_concedido' => 100])));
        $this->assertArrayHasKey('situacao', $this->erros(fn () => $a->entregar($b, $tecnica, ['recebedor_nome' => 'Fulana'])));
        $this->assertArrayHasKey('parecer', $this->erros(fn () => $a->parecer($b, $tecnica, 'favoravel', '  ')));

        // Parecer desfavorável bloqueia o deferimento até um novo parecer
        $a->parecer($b, $tecnica, 'desfavoravel', 'Renda acima do critério.');
        $this->assertArrayHasKey('situacao', $this->erros(fn () => $a->deferir($b->fresh(), $coord, ['valor_concedido' => 100])));
        $a->parecer($b->fresh(), $tecnica, 'favoravel', 'Revisão: renda caiu após demissão.');
        $a->deferir($b->fresh(), $coord, ['valor_concedido' => 100]);

        // Valor acima do teto, entrega futura e anterior à concessão
        $teto = $this->pedido($this->tipo(['nome' => 'Com teto']));
        $a->parecer($teto, $tecnica, 'favoravel', 'ok');
        $this->assertArrayHasKey('valor_concedido', $this->erros(fn () => $a->deferir($teto->fresh(), $coord, ['valor_concedido' => 999])));

        $b->refresh();
        $this->assertArrayHasKey('entregue_em', $this->erros(fn () => $a->entregar($b, $tecnica, ['entregue_em' => today()->addDay()->toDateString(), 'recebedor_nome' => 'Fulana'])));
        $this->assertArrayHasKey('recebedor_nome', $this->erros(fn () => $a->entregar($b, $tecnica, ['entregue_em' => today()->toDateString(), 'recebedor_nome' => ''])));

        // Entregue é definitivo: não cancela nem indefere
        $a->entregar($b, $tecnica, ['entregue_em' => today()->toDateString(), 'recebedor_nome' => 'Fulana']);
        $this->assertArrayHasKey('situacao', $this->erros(fn () => $a->cancelar($b->fresh(), $coord, 'Engano no cadastro')));
        $this->assertArrayHasKey('situacao', $this->erros(fn () => $a->indeferir($b->fresh(), $coord, 'Sem critério')));
    }

    public function test_indeferir_e_cancelar_exigem_justificativa(): void
    {
        $coord = $this->usuario('coordenacao_suas', $this->cras, 'Coordenadora');
        $a = app(AndamentoBeneficio::class);
        $tipo = $this->tipo();
        $b = $this->pedido($tipo);

        $this->assertArrayHasKey('justificativa', $this->erros(fn () => $a->indeferir($b, $coord, '')));
        $a->indeferir($b, $coord, 'Renda per capita acima do critério.');
        $b->refresh();
        $this->assertSame('indeferido', $b->situacao);
        $this->assertSame($coord->id, $b->decidido_por);
        $this->assertSame(0, $this->pedido($tipo)->concessoesNoPeriodo(), 'Indeferido não consome o limite');

        $c = $this->pedido($tipo);
        $a->cancelar($c, $coord, 'Família mudou de município.');
        $this->assertSame('cancelado', $c->fresh()->situacao);
    }

    public function test_cada_etapa_exige_a_sua_permissao_e_a_unidade(): void
    {
        $recepcao = $this->usuario('recepcao_suas', $this->cras, 'Recepção');
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $outroCras = $this->usuario('coordenacao_suas', $this->creas, 'Coordenação do CREAS');
        $a = app(AndamentoBeneficio::class);
        $b = $this->pedido();

        // Recepção pede, mas não dá parecer nem decide
        $this->assertTrue($recepcao->can('social.beneficios.solicitar'));
        foreach ([fn () => $a->parecer($b, $recepcao, 'favoravel', 'x'), fn () => $a->indeferir($b, $recepcao, 'sem critério')] as $passo) {
            try {
                $passo();
                $this->fail('Esperava AuthorizationException');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Técnica emite parecer, mas não decide
        $a->parecer($b, $tecnica, 'favoravel', 'ok');
        $this->expectException(AuthorizationException::class);
        $a->deferir($b->fresh(), $tecnica, ['valor_concedido' => 100]);
    }

    public function test_unidade_nao_enxerga_pedido_de_outra_unidade(): void
    {
        $outraCoord = $this->usuario('coordenacao_suas', $this->creas, 'Coordenação do CREAS');
        $b = $this->pedido();

        $this->assertFalse($b->visivelPara($outraCoord));
        $this->expectException(AuthorizationException::class);
        app(AndamentoBeneficio::class)->indeferir($b, $outraCoord, 'Não deveria conseguir');
    }

    public function test_painel_lista_cria_e_executa_etapas(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $coord = $this->usuario('coordenacao_suas', $this->cras, 'Coordenadora');
        $tipo = $this->tipo();
        $familia = $this->familia();

        $this->flushSession();
        $this->actingAs($tecnica);
        $this->get($this->noOrgao(BeneficioResource::getUrl()))->assertOk();

        Livewire::test(ManageBeneficios::class)
            ->callAction('create', [
                'pessoa_id' => $familia->responsavel->id, 'unidade_id' => $this->cras->id, 'solicitado_em' => today()->toDateString(),
                'tipo_id' => $tipo->id, 'item' => 'Cesta básica', 'quantidade' => 1, 'motivo' => 'Sem renda no mês.',
            ])->assertHasNoFormErrors();
        $b = Beneficio::firstOrFail();
        $this->assertSame($tecnica->id, $b->user_id);

        // Erro de regra aparece no formulário do modal
        Livewire::test(ManageBeneficios::class)
            ->callAction('create', [
                'pessoa_id' => $familia->responsavel->id, 'unidade_id' => $this->cras->id, 'solicitado_em' => today()->toDateString(),
                'tipo_id' => $tipo->id, 'item' => 'Cesta básica', 'quantidade' => 1, 'motivo' => 'x', 'valor_solicitado' => 999,
            ])->assertHasFormErrors(['valor_solicitado']);

        Livewire::test(ManageBeneficios::class)
            ->assertActionVisible(TestAction::make('parecer')->table($b))
            ->assertActionHidden(TestAction::make('deferir')->table($b))
            ->callAction(TestAction::make('parecer')->table($b), ['parecer_resultado' => 'favoravel', 'parecer' => 'Critérios atendidos.'])
            ->assertHasNoFormErrors();
        $this->assertSame('com_parecer', $b->fresh()->situacao);

        // Coordenação decide; erro do limite volta no modal
        $this->flushSession();
        $this->actingAs($coord);
        Livewire::test(ManageBeneficios::class)
            ->assertActionVisible(TestAction::make('deferir')->table($b->fresh()))
            ->callAction(TestAction::make('deferir')->table($b->fresh()), ['item' => 'Cesta básica', 'quantidade' => 1, 'valor_concedido' => 999])
            ->assertHasFormErrors(['valor_concedido']);
        Livewire::test(ManageBeneficios::class)
            ->callAction(TestAction::make('deferir')->table($b->fresh()), ['item' => 'Cesta básica', 'quantidade' => 1, 'valor_concedido' => 150])
            ->assertHasNoFormErrors();
        $this->assertSame('deferido', $b->fresh()->situacao);

        // Recepção vê o pedido, mas não tem as etapas de parecer e decisão
        $recepcao = $this->usuario('recepcao_suas', $this->cras, 'Recepção');
        $this->flushSession();
        $this->actingAs($recepcao);
        Livewire::test(ManageBeneficios::class)
            ->assertActionHidden(TestAction::make('parecer')->table($b->fresh()))
            ->assertActionHidden(TestAction::make('deferir')->table($b->fresh()))
            ->assertActionHidden(TestAction::make('indeferir')->table($b->fresh()));

        // Entrega pelo painel e recibo disponível
        $this->flushSession();
        $this->actingAs($tecnica);
        Livewire::test(ManageBeneficios::class)
            ->assertActionHidden(TestAction::make('recibo')->table($b->fresh()))
            ->callAction(TestAction::make('entregar')->table($b->fresh()), ['entregue_em' => today()->toDateString(), 'recebedor_nome' => 'Maria Souza'])
            ->assertHasNoFormErrors();
        $this->assertSame('entregue', $b->fresh()->situacao);
        Livewire::test(ManageBeneficios::class)->removeTableFilter('pendentes')
            ->assertActionVisible(TestAction::make('recibo')->table($b->fresh()));
    }

    public function test_prontuario_e_licenca_opcional(): void
    {
        $tecnica = $this->usuario('tecnico_suas', $this->cras);
        $familia = $this->familia();
        $this->requerente = $familia->responsavel;
        $p = Prontuario::create(['familia_id' => $familia->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'busca_ativa']);
        $this->pedido();
        $this->assertSame(1, $p->beneficios()->count());

        $this->flushSession();
        $this->actingAs($tecnica);
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'prontuario', 'id' => $p->id])))->assertOk();

        // Licença do SUAS sem a funcionalidade de benefícios
        $this->tenant->modulos()->where('modulo', 'assistencia-social')->update(['recursos' => json_encode([])]);
        $this->tenant->refresh();
        $this->assertFalse(BeneficioResource::canViewAny());
        $this->get($this->noOrgao(BeneficioResource::getUrl()))->assertForbidden();
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'prontuario', 'id' => $p->id])))->assertOk();
    }
}
