<?php

namespace Modules\Educacao\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;

class RematriculaTest extends EducacaoTestCase
{
    public function test_rematricula_promove_retem_e_identifica_concluintes(): void
    {
        $g = app(GestaoMatricula::class);
        $escola = $this->escola();
        $mats = [];
        foreach ([['4º ano', 'aprovado'], ['4º ano', 'reprovado'], ['9º ano', 'aprovado'], ['Pré II', 'aprovado'], ['4º ano', 'cursando']] as $i => [$serie, $situacao]) {
            $t = $this->turma($escola, $serie, nome: (string) $i);
            $m = $g->matricular(['aluno_id' => $this->aluno("Aluno {$i}")->id, 'escola_id' => $escola->id, 'ano_letivo_id' => $this->ano->id, 'serie_id' => $t->serie_id, 'turma_id' => $t->id]);
            $m->update(['situacao' => $situacao]);
            $mats[] = $m;
        }
        $proximo = AnoLetivo::create(['ano' => 2028, 'inicio' => '2028-02-01', 'fim' => '2028-12-15']);

        $r = $g->rematricular($this->ano, $proximo);
        $this->assertSame(['rematriculados' => 3, 'concluintes' => 1, 'ja_matriculados' => 0, 'sem_resultado' => 1], $r);

        $nova = fn (Matricula $m) => Matricula::where('aluno_id', $m->aluno_id)->where('ano_letivo_id', $proximo->id)->first();
        $this->assertSame('5º ano', $nova($mats[0])->serie->nome);
        $this->assertSame('4º ano', $nova($mats[1])->serie->nome);
        $this->assertNull($nova($mats[2]));
        $this->assertSame('1º ano', $nova($mats[3])->serie->nome);
        $this->assertNull($nova($mats[0])->turma_id);

        $this->assertSame(3, $g->rematricular($this->ano, $proximo)['ja_matriculados']); // idempotente

        try {
            $g->encerrarAno($this->ano);
            $this->fail('Encerrou com aluno cursando');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('1 matrícula(s) cursando', $e->errors()['situacao'][0]);
        }
        $mats[4]->update(['situacao' => 'aprovado']);
        $g->encerrarAno($this->ano);
        $this->assertSame('encerrado', $this->ano->fresh()->situacao);
    }

    public function test_historico_escolar_em_pdf(): void
    {
        $escola = $this->escola();
        $t = $this->turma($escola);
        $m = app(GestaoMatricula::class)->matricular(['aluno_id' => $this->aluno('Ana')->id, 'escola_id' => $escola->id, 'ano_letivo_id' => $this->ano->id, 'serie_id' => $t->serie_id, 'turma_id' => $t->id]);
        $id = $m->aluno_id;
        tenancy()->end();

        $this->actingAs($this->admin)->get("http://edu.localhost/educacao/documentos/historico/{$id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
