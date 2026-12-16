<?php

namespace Modules\Educacao\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Pages\DiarioDeClasse;
use Modules\Educacao\Filament\Pages\LancarNotas;
use Modules\Educacao\Models\Aula;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Nota;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Services\Rendimento;

class DiarioTest extends EducacaoTestCase
{
    private Turma $turmaA;

    /** @var Matricula[] */
    private array $mats = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 10:00');

        $escola = $this->escola();
        $this->turmaA = $this->turma($escola);
        foreach (['Ana', 'Bruno', 'Carla'] as $nome) {
            $this->mats[] = app(GestaoMatricula::class)->matricular(['aluno_id' => $this->aluno($nome)->id, 'escola_id' => $escola->id,
                'ano_letivo_id' => $this->ano->id, 'serie_id' => $this->turmaA->serie_id, 'turma_id' => $this->turmaA->id]);
        }
        Carbon::setTestNow('2027-06-20 10:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function mat(): int
    {
        return Componente::where('nome', 'Matemática')->value('id');
    }

    public function test_registra_chamada_e_atualiza_no_mesmo_dia(): void
    {
        [$ana, $bruno] = $this->mats;
        $diario = app(Diario::class);

        $diario->registrarAula($this->admin, $this->turmaA, $this->mat(), '2027-06-01', [$bruno->id => false], quantidade: 2, conteudo: 'Frações');
        $aula = $diario->registrarAula($this->admin, $this->turmaA, $this->mat(), '2027-06-01', [$bruno->id => false], [$bruno->id => true], 2);

        $this->assertSame(1, Aula::count());
        $this->assertSame(3, $aula->frequencias()->count());
        $this->assertTrue($aula->frequencias()->where('matricula_id', $ana->id)->value('presente'));
        $this->assertTrue($aula->frequencias()->where('matricula_id', $bruno->id)->value('justificada'));
    }

    public function test_frequencia_percentual_abona_justificadas(): void
    {
        [, $bruno] = $this->mats;
        $diario = app(Diario::class);
        $diario->registrarAula($this->admin, $this->turmaA, $this->mat(), '2027-06-01', [$bruno->id => false], quantidade: 2);
        $diario->registrarAula($this->admin, $this->turmaA, $this->mat(), '2027-06-02', [$bruno->id => false], [$bruno->id => true], 1);
        $diario->registrarAula($this->admin, $this->turmaA, $this->mat(), '2027-06-03', [], quantidade: 1);

        $f = Rendimento::de($bruno)->frequencia();
        $this->assertSame(['total' => 4, 'presencas' => 2, 'faltas' => 2, 'percentual' => 50.0], $f);
        $this->assertTrue(Rendimento::de($bruno)->infrequente());
    }

    public function test_bloqueia_data_futura_e_fora_do_ano(): void
    {
        foreach (['2027-06-25', '2027-01-10'] as $data) {
            try {
                app(Diario::class)->registrarAula($this->admin, $this->turmaA, $this->mat(), $data, []);
                $this->fail("Aceitou {$data}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('data', $e->errors());
            }
        }
    }

    public function test_professor_so_lanca_onde_esta_atribuido(): void
    {
        $prof = $this->usuario('professor');
        $outra = $this->turma($this->turmaA->escola, nome: 'B');
        $this->turmaA->professores()->create(['user_id' => $prof->id, 'componente_id' => $this->mat()]);

        $this->assertSame([$this->turmaA->id], Turma::doDiario($prof)->pluck('id')->all());
        $this->assertSame(['Matemática'], $this->turmaA->componentesPara($prof)->pluck('nome')->all());

        app(Diario::class)->registrarAula($prof, $this->turmaA, $this->mat(), '2027-06-01', []);

        $lingua = Componente::where('nome', 'Língua Portuguesa')->value('id');
        foreach ([[$this->turmaA, $lingua], [$outra, $this->mat()]] as [$turma, $comp]) {
            try {
                app(Diario::class)->registrarAula($prof, $turma, $comp, '2027-06-01', []);
                $this->fail('Professor lançou fora da atribuição');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('turma_id', $e->errors());
            }
        }
    }

    public function test_notas_media_e_resultado_final(): void
    {
        [$ana, $bruno, $carla] = $this->mats;
        $diario = app(Diario::class);
        $periodos = $this->ano->periodos()->orderBy('numero')->get();
        $componentes = $this->turmaA->serie->componentes;

        // Ana: 8 em tudo; Bruno: 4 em tudo; Carla: só o 1º período (pendente)
        foreach ($componentes as $c) {
            foreach ($periodos as $p) {
                $lanc = [$ana->id => ['nota' => 8], $bruno->id => ['nota' => 4]];
                if ($p->numero === 1) {
                    $lanc[$carla->id] = ['nota' => 7];
                }
                $diario->lancarNotas($this->admin, $this->turmaA, $c->id, $p, $lanc);
            }
        }
        $diario->lancarNotas($this->admin, $this->turmaA, $this->mat(), $periodos[0], [$ana->id => ['nota' => 9]]); // atualiza
        $this->assertSame(1, Nota::where('matricula_id', $ana->id)->where('componente_id', $this->mat())->where('periodo_id', $periodos[0]->id)->count());

        $linha = Rendimento::de($ana)->boletim()->firstWhere('componente', 'Matemática');
        $this->assertSame(8.3, $linha['media']);
        $this->assertSame('aprovado', $linha['situacao']);

        $resultado = $diario->fecharResultado($this->turmaA);
        $this->assertSame(['aprovado' => 1, 'reprovado' => 1, 'pendente' => 1], $resultado);
        $this->assertSame('aprovado', $ana->fresh()->situacao);
        $this->assertSame('reprovado', $bruno->fresh()->situacao);
        $this->assertSame('cursando', $carla->fresh()->situacao);
    }

    public function test_nota_fora_da_escala_e_rejeitada(): void
    {
        $this->expectException(ValidationException::class);
        app(Diario::class)->lancarNotas($this->admin, $this->turmaA, $this->mat(), $this->ano->periodos()->first(), [$this->mats[0]->id => ['nota' => 11]]);
    }

    public function test_tela_de_chamada_carrega_e_salva(): void
    {
        $prof = $this->usuario('professor');
        $this->turmaA->professores()->create(['user_id' => $prof->id]);
        $this->actingAs($prof);

        $tela = Livewire::test(DiarioDeClasse::class)
            ->set('data.turma_id', $this->turmaA->id)
            ->set('data.componente_id', $this->mat())
            ->set('data.data', '2027-06-01');

        $alunos = $tela->get('data.alunos');
        $this->assertCount(3, $alunos);
        $chave = array_key_first($alunos);
        $tela->set("data.alunos.{$chave}.presente", false)->call('salvar')->assertHasNoErrors();

        $aula = Aula::sole();
        $this->assertSame($prof->id, $aula->user_id);
        $this->assertSame(1, $aula->frequencias()->where('presente', false)->count());
    }

    public function test_tela_de_notas_salva(): void
    {
        $periodo = $this->ano->periodos()->first();
        $tela = Livewire::test(LancarNotas::class)
            ->set('data.turma_id', $this->turmaA->id)
            ->set('data.componente_id', $this->mat())
            ->set('data.periodo_id', $periodo->id);

        foreach (array_keys($tela->get('data.alunos')) as $chave) {
            $tela->set("data.alunos.{$chave}.nota", '7.5');
        }
        $tela->call('salvar')->assertHasNoErrors();

        $this->assertSame(3, Nota::where('nota', 7.5)->count());
    }

    public function test_perfil_sem_diario_nao_acessa_tela(): void
    {
        $nutri = $this->usuario('nutricionista');
        tenancy()->end();
        $this->actingAs($nutri)->get('http://edu.localhost/app/educacao/diario')->assertForbidden();
    }
}
