<?php

namespace Modules\Educacao\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Filament\Resources\Rotas\Pages\CreateRota;
use Modules\Educacao\Filament\Resources\Rotas\Pages\EditRota;
use Modules\Educacao\Filament\Resources\Rotas\RotaResource;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Rota;
use Modules\Frota\Filament\Resources\Rotas\RotaResource as RotasDaFrota;
use Modules\Frota\Filament\Resources\Veiculos\VeiculoResource;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Models\Rota as RotaDaFrota;
use Modules\Frota\Models\Veiculo;

class TransporteTest extends EducacaoTestCase
{
    private Escola $escola;

    private Rota $rota;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escola = $this->escola();
        $veiculo = Veiculo::create(['placa' => 'abc-1d23', 'descricao' => 'Van', 'tipo' => 'van', 'capacidade' => 2, 'vistoria_validade' => now()->addMonth()]);
        $motorista = Motorista::create(['nome' => 'Condutor', 'cnh_categoria' => 'D', 'cnh_validade' => now()->addYear(), 'curso_escolar_validade' => now()->addYear()]);
        $this->rota = app(TransporteEscolar::class)->criarRota(['ano_letivo_id' => $this->ano->id, 'codigo' => 'R1', 'nome' => 'Rota 1', 'turno' => 'matutino',
            'veiculo_id' => $veiculo->id, 'motorista_id' => $motorista->id, 'escolas' => [$this->escola->id]]);
    }

    private function matricula(string $nome, ?Escola $escola = null, array $extra = []): Matricula
    {
        $escola ??= $this->escola;
        $turma = $this->turma($escola, nome: uniqid());

        return app(GestaoMatricula::class)->matricular(['aluno_id' => $this->aluno($nome)->id, 'escola_id' => $escola->id,
            'ano_letivo_id' => $this->ano->id, 'serie_id' => $turma->serie_id, ...$extra]);
    }

    public function test_vincula_respeitando_lotacao_e_escola(): void
    {
        $t = app(TransporteEscolar::class);
        $a = $this->matricula('A');
        $t->vincular($this->rota, $a, 'Ponto 1');
        $t->vincular($this->rota, $this->matricula('B'));

        $this->assertSame('ABC1D23', Veiculo::first()->placa);
        $this->assertTrue($a->fresh()->utiliza_transporte);

        foreach ([
            fn () => $t->vincular($this->rota, $this->matricula('C')),                       // lotada (2 lugares)
            fn () => $t->vincular($this->rota, $a),                                          // repetido
            fn () => $t->vincular($this->rota, $this->matricula('D', $this->escola('Outra'))), // escola não atendida
        ] as $i => $tentativa) {
            try {
                $tentativa();
                $this->fail("Tentativa {$i} aceita");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('matricula_id', $e->errors());
            }
        }
    }

    public function test_pendencias_e_alunos_sem_rota(): void
    {
        $this->matricula('Sem rota', extra: ['utiliza_transporte' => true]);
        Veiculo::first()->update(['vistoria_validade' => now()->subDay()]);
        $semCurso = Motorista::create(['nome' => 'Sem curso', 'cnh_categoria' => 'B', 'cnh_validade' => now()->addYear()]);
        $this->rota->update(['motorista_id' => $semCurso->id]);
        // condutor e veículo de outras secretarias não entram nas pendências do transporte escolar
        Motorista::create(['nome' => 'Da saúde', 'cnh_categoria' => 'B']);
        Veiculo::create(['placa' => 'XYZ9A99', 'descricao' => 'Ambulância', 'tipo' => 'ambulancia', 'capacidade' => 3]);

        $msgs = app(TransporteEscolar::class)->pendencias($this->ano)->pluck('mensagem')->implode("\n");

        $this->assertStringContainsString('vistoria vencida', $msgs);
        $this->assertStringContainsString('CNH sem categoria D', $msgs);
        $this->assertStringContainsString('Curso de transporte escolar', $msgs);
        $this->assertStringContainsString('1 aluno(s) declaram usar transporte', $msgs);
        $this->assertStringNotContainsString('Da saúde', $msgs);
        $this->assertStringNotContainsString('XYZ9A99', $msgs);
    }

    public function test_pdfs_e_permissoes_do_transporte(): void
    {
        app(TransporteEscolar::class)->vincular($this->rota, $this->matricula('Ana'));
        $gestor = $this->usuario('gestor_transporte');
        $professor = $this->usuario('professor');
        $id = $this->rota->id;
        $this->actingAs($gestor);
        $this->assertTrue(RotaResource::canViewAny());
        $this->assertTrue(VeiculoResource::canCreate());
        $this->assertFalse(RotasDaFrota::canViewAny()); // órgão sem o módulo Frota: só os cadastros vêm com o transporte escolar
        $this->actingAs($professor);
        $this->assertFalse(RotaResource::canViewAny());
        $this->assertFalse(VeiculoResource::canViewAny());
        tenancy()->end();

        foreach (["/educacao/documentos/lista-rota/{$id}", '/educacao/relatorios/transporte'] as $url) {
            $r = $this->actingAs($gestor)->get("http://edu.localhost{$url}");
            $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->actingAs($professor)->get('http://edu.localhost/educacao/relatorios/transporte')->assertForbidden();
        $this->actingAs($gestor)->get('http://edu.localhost/app/rotas-escolares')->assertOk();
    }

    public function test_rota_escolar_e_uma_rota_da_frota(): void
    {
        $generica = RotaDaFrota::findOrFail($this->rota->id);
        $this->assertSame('escolar', $generica->finalidade);
        $this->assertTrue($generica->gerenciadaPorModulo());
        $this->assertSame($this->ano->id, $this->rota->anoLetivoId());

        RotaDaFrota::create(['finalidade' => 'saude', 'codigo' => 'S1', 'nome' => 'Hemodiálise']);
        $this->assertSame(['R1'], Rota::pluck('codigo')->all());          // a Educação só enxerga as escolares
        $this->assertSame(2, RotaDaFrota::count());                        // a frota enxerga todas
        $this->assertSame(1, Rota::doAno($this->ano)->count());
    }

    public function test_formulario_grava_rota_da_frota_e_dados_escolares(): void
    {
        $dados = ['escolar' => ['ano_letivo_id' => $this->ano->id, 'zona' => 'urbana', 'poder_publico' => 'municipal'],
            'nome' => 'Rota 2', 'turno' => 'vespertino', 'escolas' => [$this->escola->id], 'dias_semana' => [1, 3, 5]];

        Livewire::test(CreateRota::class)->fillForm([...$dados, 'codigo' => 'R1'])->call('create')
            ->assertHasFormErrors(['codigo']); // já existe no ano
        Livewire::test(CreateRota::class)->fillForm([...$dados, 'codigo' => 'R2'])->call('create')->assertHasNoFormErrors();

        $rota = Rota::where('codigo', 'R2')->sole();
        $this->assertSame('escolar', $rota->finalidade);
        $this->assertSame('urbana', $rota->escolar->zona);
        $this->assertSame([1, 3, 5], $rota->dias_semana);
        $this->assertSame([$this->escola->id], $rota->escolas->pluck('id')->all());

        Livewire::test(EditRota::class, ['record' => $rota->id])
            ->assertFormSet(['escolar.zona' => 'urbana', 'codigo' => 'R2'])
            ->fillForm(['escolar.zona' => 'rural'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('rural', $rota->escolar()->first()->zona);
    }
}
