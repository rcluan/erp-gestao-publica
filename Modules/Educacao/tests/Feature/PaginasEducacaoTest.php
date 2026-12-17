<?php

namespace Modules\Educacao\Tests\Feature;

use Modules\Educacao\Actions\GestaoMatricula;

/** Abre todas as páginas do módulo com dados (pega erros de renderização). */
class PaginasEducacaoTest extends EducacaoTestCase
{
    public function test_todas_as_paginas_abrem(): void
    {
        $escola = $this->escola();
        $turma = $this->turma($escola);
        $aluno = $this->aluno();
        $m = app(GestaoMatricula::class)->matricular(['aluno_id' => $aluno->id, 'escola_id' => $escola->id,
            'ano_letivo_id' => $this->ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $turma->id]);
        $serie = $turma->serie_id;
        tenancy()->end();

        $urls = [
            '/app/escolas', '/app/escolas/create', "/app/escolas/{$escola->id}/edit",
            '/app/anos-letivos', '/app/anos-letivos/create', "/app/anos-letivos/{$this->ano->id}/edit",
            '/app/series', '/app/series/create', "/app/series/{$serie}/edit", '/app/componentes',
            '/app/turmas', '/app/turmas/create', "/app/turmas/{$turma->id}/edit",
            '/app/alunos', '/app/alunos/create', "/app/alunos/{$aluno->id}", "/app/alunos/{$aluno->id}/edit",
            '/app/matriculas', '/app/matriculas/create', "/app/matriculas/{$m->id}",
            '/app/educacao/diario', '/app/educacao/notas', '/app/educacao/relatorios', '/app',
            '/app/rotas-escolares', '/app/rotas-escolares/create', '/app/frota/veiculos', '/app/frota/condutores', '/app/cardapios', '/app/cardapios/create',
            '/app/estoque', '/app/generos', '/app/fornecedores', '/app/refeicoes',
            '/app/profissionais-escolares', '/app/profissionais-escolares/create', '/app/educacao/censo-escolar',
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get("http://edu.localhost{$url}")->assertOk();
        }
    }
}
