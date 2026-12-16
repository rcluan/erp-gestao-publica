<?php

namespace Modules\Educacao\Tests\Feature;

use App\Support\Modulos\Modulos;
use Livewire\Livewire;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Pages\DiarioDeClasse;
use Modules\Educacao\Filament\Pages\Relatorios;
use Modules\Educacao\Filament\Resources\Cardapios\CardapioResource;
use Modules\Educacao\Filament\Resources\Matriculas\Pages\CreateMatricula;
use Modules\Educacao\Filament\Resources\Rotas\RotaResource;
use Modules\Educacao\Filament\Widgets\AlunosInfrequentes;
use Modules\Educacao\Filament\Widgets\IndicadoresEducacao;

/** Funcionalidades da Educação desligadas na licença somem de telas, relatórios e indicadores. */
class FuncionalidadesTest extends EducacaoTestCase
{
    private function licenciar(array $recursos): void
    {
        $this->tenant->modulos()->where('modulo', 'educacao')->update(['recursos' => json_encode($recursos)]);
        $this->tenant->refresh();
    }

    public function test_tudo_habilitado_por_padrao(): void
    {
        foreach (['educacao', 'educacao.nucleo', 'educacao.diario', 'educacao.transporte', 'educacao.alimentacao'] as $chave) {
            $this->assertTrue(Modulos::habilitado($chave), $chave);
        }
        $this->assertFalse(Modulos::habilitado('educacao.inexistente'));
    }

    public function test_so_nucleo_contratado(): void
    {
        $this->licenciar([]);
        $escola = $this->escola();
        $turma = $this->turma($escola);
        $m = app(GestaoMatricula::class)->matricular(['aluno_id' => $this->aluno()->id, 'escola_id' => $escola->id,
            'ano_letivo_id' => $this->ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $turma->id]);

        $this->assertTrue(Modulos::habilitado('educacao.nucleo'));
        $this->assertFalse($this->admin->can('edu.diario.todas'));
        $this->assertFalse($this->admin->can('edu.transporte.gerenciar'));
        $this->assertFalse(RotaResource::canViewAny());
        $this->assertFalse(CardapioResource::canViewAny());
        $this->assertFalse(DiarioDeClasse::canAccess());
        $this->assertFalse(AlunosInfrequentes::canView());
        $this->assertSame(['Matrículas e frequência'], array_keys(Relatorios::tiposPermitidos()));
        $this->assertSame(['quantitativo', 'lista-turma'], array_keys(Relatorios::tiposPermitidos()['Matrículas e frequência']));

        Livewire::test(IndicadoresEducacao::class)->assertDontSee('Transporte escolar')->assertDontSee('frequência mínima');
        Livewire::test(CreateMatricula::class)->assertFormFieldIsHidden('utiliza_transporte');

        tenancy()->end();
        $base = 'http://edu.localhost';
        $this->actingAs($this->admin)->get("{$base}/educacao/documentos/declaracao-matricula/{$m->id}")->assertOk();
        $this->actingAs($this->admin)->get("{$base}/educacao/documentos/boletim/{$m->id}")->assertForbidden();
        $this->actingAs($this->admin)->get("{$base}/educacao/relatorios/transporte")->assertForbidden();
        $this->actingAs($this->admin)->get("{$base}/educacao/relatorios/estoque?local=central")->assertForbidden();
        $this->actingAs($this->admin)->get("{$base}/app/matriculas/{$m->id}")->assertOk()->assertDontSee('Rendimento escolar');
    }

    public function test_religar_devolve_acesso(): void
    {
        $this->licenciar(['diario']);
        $this->assertFalse(Modulos::habilitado('educacao.transporte'));
        $this->licenciar(['diario', 'transporte']);
        $this->assertTrue(Modulos::habilitado('educacao.transporte'));
        $this->assertTrue(RotaResource::canViewAny());
    }
}
