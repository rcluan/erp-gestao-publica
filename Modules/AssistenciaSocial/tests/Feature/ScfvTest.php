<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use App\Models\Pessoa;
use App\Models\Unidade;
use Filament\Actions\Testing\TestAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\AssistenciaSocial\Actions\FrequenciaScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\GrupoScfvResource;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\Pages\ViewGrupoScfv;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers\EncontrosRelationManager;
use Modules\AssistenciaSocial\Filament\Resources\GruposScfv\RelationManagers\InscricoesRelationManager;
use Modules\AssistenciaSocial\Models\GrupoScfv;
use Modules\AssistenciaSocial\Models\InscricaoScfv;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Violacao;
use Modules\AssistenciaSocial\Support\Scfv;

class ScfvTest extends SocialTestCase
{
    private function grupo(array $dados = []): GrupoScfv
    {
        return GrupoScfv::create([
            'unidade_id' => $this->cras->id, 'nome' => 'Grupo Crescer', 'faixa_etaria' => '6_15', 'capacidade' => 2, ...$dados,
        ]);
    }

    private function crianca(string $nome, int $anos = 10): Pessoa
    {
        return Pessoa::create(['nome' => $nome, 'data_nascimento' => now()->subYears($anos)->subMonth()->toDateString()]);
    }

    /** URL gerada pelo Laravel → domínio do órgão de teste. */
    private function noOrgao(string $url): string
    {
        $u = parse_url($url);

        return 'http://suas.localhost'.($u['path'] ?? '/').(isset($u['query']) ? '?'.$u['query'] : '');
    }

    private function erro(callable $acao): array
    {
        try {
            $acao();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Era esperada uma ValidationException.');
    }

    public function test_regras_da_inscricao(): void
    {
        $grupo = $this->grupo();
        $familia = $this->familia();
        $filho = $familia->membros()->where('parentesco', 'filho')->first();

        $i = InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $filho->id]);
        $this->assertSame($familia->id, $i->familia_id);
        $this->assertFalse($i->prioritario);
        $this->assertSame(today()->toDateString(), $i->inscrito_em->toDateString());

        // Fora da faixa etária
        $adulto = $familia->responsavel;
        $this->assertArrayHasKey('pessoa_id', $this->erro(fn () => InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $adulto->id])));
        // Grupo intergeracional aceita qualquer idade
        $inter = $this->grupo(['nome' => 'Intergeracional', 'faixa_etaria' => 'intergeracional', 'capacidade' => 10]);
        InscricaoScfv::create(['grupo_id' => $inter->id, 'pessoa_id' => $adulto->id]);

        // Uma participação ativa por pessoa
        $this->assertArrayHasKey('pessoa_id', $this->erro(fn () => InscricaoScfv::create(['grupo_id' => $inter->id, 'pessoa_id' => $filho->id])));

        // Situação prioritária exige o documento que a comprova; o indicador é derivado das situações
        $outra = $this->crianca('Outra Criança');
        $this->assertArrayHasKey('comprovacao', $this->erro(fn () => InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $outra->id, 'situacoes_prioritarias' => ['trabalho_infantil']])));
        $p = InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $outra->id, 'situacoes_prioritarias' => ['trabalho_infantil', 'inventada'], 'comprovacao' => 'Relatório 1/2026']);
        $this->assertTrue($p->prioritario);
        $this->assertSame(['trabalho_infantil'], $p->situacoes_prioritarias);

        // Lotado (capacidade 2)
        $terceira = $this->crianca('Terceira Criança');
        $this->assertArrayHasKey('grupo_id', $this->erro(fn () => InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $terceira->id])));

        // Desligar libera a vaga e permite inscrever em outro grupo
        $i->desligar('transferencia');
        InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $terceira->id]);
        InscricaoScfv::create(['grupo_id' => $inter->id, 'pessoa_id' => $filho->id]);
        $this->assertSame(2, $grupo->ativas()->count());
    }

    public function test_situacoes_sugeridas_a_partir_do_creas(): void
    {
        $adolescente = Pessoa::create(['nome' => 'Adolescente', 'data_nascimento' => now()->subYears(16)->toDateString()]);
        $this->assertSame([], Scfv::situacoesSugeridas($adolescente));

        MedidaSocioeducativa::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $adolescente->id, 'tipo' => 'la', 'determinada_em' => today(), 'prazo_meses' => 6]);
        Violacao::create(['unidade_id' => $this->creas->id, 'pessoa_id' => $adolescente->id, 'tipos' => ['trabalho_infantil', 'violencia_fisica'],
            'data_conhecimento' => today(), 'origem' => 'conselho_tutelar']);

        $this->assertEqualsCanonicalizing(['mse', 'trabalho_infantil', 'violencia_negligencia'], array_keys(Scfv::situacoesSugeridas($adolescente)));

        MedidaSocioeducativa::query()->update(['situacao' => 'cumprida']);
        Violacao::query()->update(['situacao' => 'encerrada']);
        $this->assertSame(['egresso_mse'], array_keys(Scfv::situacoesSugeridas($adolescente)));
    }

    public function test_encontros_e_frequencia(): void
    {
        $grupo = $this->grupo(['capacidade' => 10]);
        $ana = InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $this->crianca('Ana')->id, 'inscrito_em' => today()->subDays(20)]);
        $bia = InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $this->crianca('Bia')->id, 'inscrito_em' => today()->subDays(20)]);
        $novo = InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $this->crianca('Caio')->id, 'inscrito_em' => today()->subDays(5)]);
        $acao = app(FrequenciaScfv::class);

        foreach ([15, 10, 8, 3] as $n => $dias) {
            $acao->registrar($grupo, ['data' => today()->subDays($dias)->toDateString(), 'tema' => "Encontro {$n}"], $n === 0 ? [$ana->id, $bia->id] : [$ana->id]);
        }

        // Só entra na chamada quem estava inscrito na data
        $this->assertSame(1, $novo->presencas()->count());
        $this->assertSame(100.0, $ana->frequencia());
        $this->assertSame(25.0, $bia->frequencia());
        $this->assertSame(3, $bia->faltasSeguidas());
        $this->assertSame(0, $ana->faltasSeguidas());

        // Corrigir a chamada de um encontro
        $ultimo = $grupo->encontros()->latest('data')->first();
        $acao->registrar($grupo, ['data' => $ultimo->data->toDateString(), 'tema' => 'Corrigido'], [$ana->id, $bia->id, $novo->id], $ultimo);
        $this->assertSame(0, $bia->faltasSeguidas());
        $this->assertSame(4, $grupo->encontros()->count());

        $this->assertArrayHasKey('data', $this->erro(fn () => $acao->registrar($grupo, ['data' => today()->subDays(10)->toDateString(), 'tema' => 'Repetido'], [])));
        $this->assertArrayHasKey('data', $this->erro(fn () => $acao->registrar($grupo, ['data' => today()->addDay()->toDateString(), 'tema' => 'Futuro'], [])));
        $this->assertArrayHasKey('data', $this->erro(fn () => $acao->registrar($grupo, ['data' => today()->subDays(40)->toDateString(), 'tema' => 'Antes'], [])));

        // Desligado depois da data continua na chamada daquela data
        $bia->desligar('desistencia', today()->subDay());
        $this->assertTrue($grupo->participantesEm(today()->subDays(2))->contains('id', $bia->id));
        $this->assertFalse($grupo->participantesEm(today())->contains('id', $bia->id));
    }

    public function test_pelo_painel_orientador_registra_frequencia_sem_ver_situacoes(): void
    {
        $outraUnidade = Unidade::create(['nome' => 'Associação parceira', 'tipo' => 'outro']);
        $orientador = $this->usuario('orientador_social', $outraUnidade, 'Orientador');
        $tecnicaOutroCras = $this->usuario('tecnico_suas', Unidade::create(['nome' => 'CRAS Norte', 'tipo' => 'cras']));
        $grupo = $this->grupo(['capacidade' => 10, 'orientador_id' => $orientador->id]);
        $outro = $this->grupo(['nome' => 'Outro grupo']);

        // Técnica do CRAS inscreve pelo painel, com situação prioritária
        $crianca = $this->crianca('Davi');
        Livewire::test(InscricoesRelationManager::class, ['ownerRecord' => $grupo, 'pageClass' => ViewGrupoScfv::class])
            ->callAction(TestAction::make('inscrever')->table(), [
                'pessoa_id' => $crianca->id, 'inscrito_em' => today()->subDays(3)->toDateString(), 'forma_acesso' => 'busca_ativa',
                'situacoes_prioritarias' => ['trabalho_infantil'], 'comprovacao' => 'Relatório 2/2026',
            ])->assertHasNoFormErrors();
        $this->assertTrue(InscricaoScfv::sole()->prioritario);

        // Orientador(a) social: só o próprio grupo, registra a chamada, não cria grupos nem inscreve, não vê as situações
        $this->flushSession();
        $this->actingAs($orientador);
        $this->assertTrue($grupo->visivelPara($orientador));
        $this->assertSame([$grupo->id], GrupoScfv::visiveisPara($orientador)->pluck('id')->all());
        $this->assertFalse(GrupoScfvResource::canCreate());
        $this->assertFalse(GrupoScfvResource::canEdit($grupo));
        $this->assertFalse(Scfv::veSituacoes());

        Livewire::test(EncontrosRelationManager::class, ['ownerRecord' => $grupo, 'pageClass' => ViewGrupoScfv::class])
            ->callAction(TestAction::make('registrar')->table(), ['data' => today()->toDateString(), 'tema' => 'Oficina de música', 'presentes' => []])
            ->assertHasNoFormErrors();
        $this->assertSame(1, $grupo->encontros()->count());
        $this->assertFalse($grupo->encontros()->first()->presencas()->first()->presente);

        Livewire::test(InscricoesRelationManager::class, ['ownerRecord' => $grupo, 'pageClass' => ViewGrupoScfv::class])
            ->assertActionHidden(TestAction::make('inscrever')->table())
            ->assertSee('Sim')->assertDontSee('Trabalho infantil');

        $this->get($this->noOrgao(GrupoScfvResource::getUrl('view', ['record' => $grupo])))->assertOk();
        $this->get($this->noOrgao(GrupoScfvResource::getUrl('view', ['record' => $outro])))->assertNotFound();
        $this->get($this->noOrgao(GrupoScfvResource::getUrl('create')))->assertForbidden();
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'scfv-frequencia', 'id' => $grupo->id, 'mes' => now()->format('Y-m')])))->assertOk();
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'scfv-participantes', 'id' => $grupo->id])))->assertForbidden();

        // Técnica de outro CRAS não vê o grupo
        $this->flushSession();
        $this->actingAs($tecnicaOutroCras);
        $this->get($this->noOrgao(GrupoScfvResource::getUrl('view', ['record' => $grupo])))->assertNotFound();
    }

    public function test_prontuario_mostra_o_scfv_da_familia_e_licenca_opcional(): void
    {
        $familia = $this->familia();
        $filho = $familia->membros()->where('parentesco', 'filho')->first();
        $p = Prontuario::create(['familia_id' => $familia->id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'busca_ativa']);
        $grupo = $this->grupo();
        InscricaoScfv::create(['grupo_id' => $grupo->id, 'pessoa_id' => $filho->id, 'situacoes_prioritarias' => ['isolamento'], 'comprovacao' => 'Relatório']);

        $this->assertSame(1, $p->inscricoesScfv()->count());
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'prontuario', 'id' => $p->id])))->assertOk();
        $this->get($this->noOrgao(route('social.documento', ['tipo' => 'scfv-participantes', 'id' => $grupo->id])))->assertOk();

        // Licença do SUAS sem a funcionalidade SCFV
        $this->tenant->modulos()->where('modulo', 'assistencia-social')->update(['recursos' => json_encode([])]);
        $this->tenant->refresh();
        $this->assertFalse(GrupoScfvResource::canViewAny());
        $this->get($this->noOrgao(GrupoScfvResource::getUrl()))->assertForbidden();
    }
}
