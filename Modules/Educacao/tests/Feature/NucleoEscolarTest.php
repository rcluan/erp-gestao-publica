<?php

namespace Modules\Educacao\Tests\Feature;

use App\Support\Modulos\Modulos;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Resources\Matriculas\Pages\CreateMatricula;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;

class NucleoEscolarTest extends EducacaoTestCase
{
    private function gestao(): GestaoMatricula
    {
        return app(GestaoMatricula::class);
    }

    private function dadosMatricula(Aluno $aluno, Turma $turma, array $extra = []): array
    {
        return array_merge(['aluno_id' => $aluno->id, 'escola_id' => $turma->escola_id, 'ano_letivo_id' => $this->ano->id,
            'serie_id' => $turma->serie_id, 'turma_id' => $turma->id], $extra);
    }

    public function test_estrutura_curricular_padrao_e_periodos(): void
    {
        $this->assertSame(13, Serie::count());
        $this->assertSame(9, Serie::where('nome', '9º ano')->first()->componentes()->count());
        $this->assertSame(0, Serie::where('nome', 'Pré II')->first()->componentes()->count());

        $periodos = $this->ano->periodos;
        $this->assertCount(4, $periodos);
        $this->assertSame('2027-02-01', $periodos->first()->inicio->toDateString());
        $this->assertSame('2027-12-15', $periodos->last()->fim->toDateString());
    }

    public function test_escola_cria_unidade_organizacional_espelho(): void
    {
        $escola = $this->escola('EMEF Nova');
        $this->assertSame('escola', $escola->unidade->tipo);

        $escola->update(['nome' => 'EMEF Nova Esperança', 'codigo_inep' => '23123456']);
        $this->assertSame('EMEF Nova Esperança', $escola->unidade->fresh()->nome);
        $this->assertSame('23123456', $escola->unidade->fresh()->codigo_externo);
    }

    public function test_matricula_gera_codigo_e_enturma(): void
    {
        $turma = $this->turma($this->escola());
        $m = $this->gestao()->matricular($this->dadosMatricula($this->aluno(), $turma));

        $this->assertSame('2027000001', $m->codigo);
        $this->assertNotNull($m->data_enturmacao);
        $this->assertSame('2027000002', $this->gestao()->matricular($this->dadosMatricula($this->aluno('Outro'), $turma))->codigo);
    }

    public function test_nao_permite_duas_matriculas_ativas_no_mesmo_ano(): void
    {
        $aluno = $this->aluno();
        $this->gestao()->matricular($this->dadosMatricula($aluno, $this->turma($this->escola('A'))));

        try {
            $this->gestao()->matricular($this->dadosMatricula($aluno, $this->turma($this->escola('B'))));
            $this->fail('deveria bloquear');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('já possui matrícula ativa', $e->errors()['aluno_id'][0]);
        }

        // Garantia também no banco (índice único parcial)
        $this->expectException(QueryException::class);
        Matricula::create($this->dadosMatricula($aluno, $this->turma($this->escola('C')), ['data_matricula' => now()]));
    }

    public function test_respeita_vagas_e_compatibilidade_da_turma(): void
    {
        $escola = $this->escola();
        $turma = $this->turma($escola, vagas: 1);
        $this->gestao()->matricular($this->dadosMatricula($this->aluno('Primeiro'), $turma));

        $this->expectExceptionMessage('não tem vagas');
        $this->gestao()->matricular($this->dadosMatricula($this->aluno('Segundo'), $turma));
    }

    public function test_turma_de_outra_serie_e_rejeitada(): void
    {
        $turma = $this->turma($this->escola(), '4º ano');

        $this->expectExceptionMessage('não pertence');
        $this->gestao()->matricular($this->dadosMatricula($this->aluno(), $turma, ['serie_id' => Serie::where('nome', '5º ano')->value('id')]));
    }

    public function test_transferencia_encerra_origem_e_cria_destino(): void
    {
        $origem = $this->gestao()->matricular($this->dadosMatricula($this->aluno(), $this->turma($this->escola('Origem'))));
        $destinoTurma = $this->turma($this->escola('Destino'));

        $nova = $this->gestao()->transferir($origem, ['escola_id' => $destinoTurma->escola_id, 'turma_id' => $destinoTurma->id, 'motivo' => 'Mudança'], '2027-05-10');

        $this->assertSame('transferido', $origem->fresh()->situacao);
        $this->assertSame('2027-05-10', $origem->fresh()->data_saida->toDateString());
        $this->assertSame('cursando', $nova->situacao);
        $this->assertSame($destinoTurma->id, $nova->turma_id);
        $this->assertCount(2, $origem->aluno->matriculas);
    }

    public function test_saida_exige_situacao_valida_e_data_coerente(): void
    {
        $m = $this->gestao()->matricular($this->dadosMatricula($this->aluno(), $this->turma($this->escola()), ['data_matricula' => '2027-02-01']));

        $this->expectExceptionMessage('anterior à matrícula');
        $this->gestao()->encerrar($m, 'abandono', '2027-01-10');
    }

    public function test_busca_de_aluno_por_nome_cpf_e_matricula(): void
    {
        $aluno = $this->aluno('Joana Darc', ['cpf' => '529.982.247-25', 'nis' => '12345678901']);
        $m = $this->gestao()->matricular($this->dadosMatricula($aluno, $this->turma($this->escola())));
        $this->aluno('Outra Pessoa');

        foreach (['joana', '52998224725', '529.982', '12345678901', $m->codigo] as $termo) {
            $this->assertSame([$aluno->id], Aluno::buscar($termo)->pluck('id')->all(), "busca '{$termo}'");
        }
    }

    public function test_secretaria_escolar_so_ve_a_propria_escola(): void
    {
        $minha = $this->escola('Minha Escola');
        $outra = $this->escola('Outra Escola');
        $this->gestao()->matricular($this->dadosMatricula($this->aluno('Meu'), $this->turma($minha)));
        $this->gestao()->matricular($this->dadosMatricula($this->aluno('Alheio'), $this->turma($outra)));

        $secretaria = $this->usuario('secretaria_escolar', $minha);
        $gestora = $this->usuario('gestor_educacao', null);

        $this->assertSame(['Minha Escola'], Escola::visiveisPara($secretaria)->pluck('nome')->all());
        $this->assertSame(1, Matricula::visiveisPara($secretaria)->count());
        $this->assertSame(2, Matricula::visiveisPara($gestora)->count());

        tenancy()->end();
        $idAlheia = $this->tenant->run(fn () => Matricula::where('escola_id', $outra->id)->value('id'));
        $idMinha = $this->tenant->run(fn () => Matricula::where('escola_id', $minha->id)->value('id'));

        $this->actingAs($secretaria)->get("http://edu.localhost/app/matriculas/{$idMinha}")->assertOk();
        $this->actingAs($secretaria)->get("http://edu.localhost/app/matriculas/{$idAlheia}")->assertNotFound();
    }

    public function test_formulario_de_matricula_mostra_erro_de_regra_no_campo(): void
    {
        $aluno = $this->aluno();
        $turma = $this->turma($this->escola());
        $this->gestao()->matricular($this->dadosMatricula($aluno, $turma));

        Livewire::test(CreateMatricula::class)
            ->fillForm($this->dadosMatricula($aluno, $this->turma($this->escola('Outra'))))
            ->call('create')
            ->assertHasFormErrors(['aluno_id']);
    }

    public function test_sem_licenca_o_modulo_fica_bloqueado(): void
    {
        $this->assertTrue(Modulos::habilitado('educacao'));
        $this->tenant->modulos()->update(['ativo' => false]);
        $this->tenant->refresh();
        tenancy()->initialize($this->tenant);

        $this->assertFalse(Modulos::habilitado('educacao'));
        tenancy()->end();
        $this->actingAs($this->admin)->get('http://edu.localhost/app/matriculas')->assertForbidden();
    }

    public function test_professor_nao_matricula(): void
    {
        $professora = $this->usuario('professor', $this->escola());
        tenancy()->end();

        $this->actingAs($professora)->get('http://edu.localhost/app/alunos')->assertOk();
        $this->actingAs($professora)->get('http://edu.localhost/app/matriculas/create')->assertForbidden();
        $this->actingAs($professora)->get('http://edu.localhost/app/escolas/create')->assertForbidden();
    }
}
