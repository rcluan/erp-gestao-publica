<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Filament\App\Resources\Familias\Pages\EditFamilia;
use App\Filament\App\Resources\Familias\RelationManagers\MembrosRelationManager;
use App\Filament\App\Resources\Pessoas\Pages\CreatePessoa;
use App\Filament\App\Resources\Pessoas\Pages\EditPessoa;
use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\User;
use Filament\Actions\AssociateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Livewire\Livewire;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

class CadastroUnicoTest extends TestCase
{
    use RecriaBanco;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = app(CriarOrgao::class)(
            ['id' => 'demo', 'nome' => 'Prefeitura demo', 'uf' => 'CE', 'municipio_ibge' => '2305308'], 'demo.localhost', [],
            ['name' => 'Admin', 'email' => 'admin@demo.gov.br', 'password' => 'segredo123'],
        );
        tenancy()->initialize($tenant);
        Filament::setCurrentPanel('app');
        $this->actingAs(User::first());
    }

    public function test_cpf_e_nis_sao_normalizados_e_unicos(): void
    {
        $p = Pessoa::create(['nome' => 'Maria', 'cpf' => '52998224725', 'nis' => '123.45678.90-1']);
        $this->assertSame('529.982.247-25', $p->cpf);
        $this->assertSame('12345678901', $p->nis);

        $this->expectException(QueryException::class);
        Pessoa::create(['nome' => 'Outra', 'cpf' => '529.982.247-25']);
    }

    public function test_detecta_possivel_duplicidade(): void
    {
        Pessoa::create(['nome' => 'José da Silva', 'data_nascimento' => '1980-05-10', 'nome_mae' => 'Ana']);

        $this->assertCount(1, Pessoa::possiveisDuplicadas('JOSÉ DA SILVA ', '1980-05-10', 'ana'));
        $this->assertCount(0, Pessoa::possiveisDuplicadas('José da Silva', '1980-05-10', 'Joana'));
        $this->assertCount(0, Pessoa::possiveisDuplicadas('José da Silva', '1981-05-10'));
    }

    public function test_cria_pessoa_com_endereco_pelo_formulario(): void
    {
        Livewire::test(CreatePessoa::class)
            ->fillForm([
                'nome' => 'Francisca Souza', 'data_nascimento' => '1990-01-02', 'sexo' => 'F',
                'cpf' => '529.982.247-25',
                'endereco' => ['logradouro' => 'Rua A', 'numero' => '10', 'bairro' => 'Centro'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Pessoa::where('cpf', '529.982.247-25')->firstOrFail();
        $this->assertSame('Centro', $p->endereco->bairro);
        $this->assertSame('2305308', $p->endereco->municipio_ibge, 'endereço herda o município do órgão');
    }

    public function test_duplicidade_exige_confirmacao_no_formulario(): void
    {
        Pessoa::create(['nome' => 'José da Silva', 'data_nascimento' => '1980-05-10']);
        $dados = ['nome' => 'José da Silva', 'data_nascimento' => '1980-05-10'];

        Livewire::test(CreatePessoa::class)->fillForm($dados)->call('create')
            ->assertHasFormErrors(['confirmo_nao_duplicada']);

        Livewire::test(CreatePessoa::class)->fillForm($dados + ['confirmo_nao_duplicada' => true])->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, Pessoa::where('nome', 'José da Silva')->count());
    }

    public function test_select_de_familia_lista_e_busca_com_rotulo(): void
    {
        $familia = Familia::create(['codigo_familiar' => '98765432100']);
        $familia->definirResponsavel(Pessoa::create(['nome' => 'Raimunda Nonata']));
        Familia::create(); // família sem responsável também precisa de rótulo

        $form = Livewire::test(CreatePessoa::class)->assertOk();     // preload das opções (onde o erro ocorria)
        $select = $form->instance()->getSchemaComponent('form.familia_id');

        $this->assertSame("Família #{$familia->id} — Raimunda Nonata", $select->getOptions()[$familia->id]);
        foreach (['raimunda', '98765', (string) $familia->id, "#{$familia->id}"] as $termo) {
            $this->assertArrayHasKey($familia->id, $select->getSearchResults($termo), "busca por '{$termo}'");
        }
        $this->assertSame([], $select->getSearchResults('inexistente'));

        // Edição de pessoa já vinculada exibe o rótulo da família selecionada
        $membro = Pessoa::create(['nome' => 'Filho', 'familia_id' => $familia->id]);
        Livewire::test(EditPessoa::class, ['record' => $membro->id])->assertOk()
            ->assertSee('Raimunda Nonata');
    }

    public function test_composicao_familiar_e_responsavel(): void
    {
        $familia = Familia::create(['renda_familiar_total' => 600]);
        $mae = Pessoa::create(['nome' => 'Mãe']);
        $filho = Pessoa::create(['nome' => 'Filho']);

        Livewire::test(MembrosRelationManager::class, ['ownerRecord' => $familia, 'pageClass' => EditFamilia::class])
            ->callAction(TestAction::make(AssociateAction::class)->table(), ['recordId' => $mae->id, 'parentesco' => 'responsavel'])
            ->callAction(TestAction::make(AssociateAction::class)->table(), ['recordId' => $filho->id, 'parentesco' => 'filho'])
            ->assertHasNoFormErrors();

        $familia->refresh();
        $this->assertSame($mae->id, $familia->responsavel_id);
        $this->assertSame('filho', $filho->fresh()->parentesco);
        $this->assertSame(300.0, $familia->rendaPerCapita());

        // Troca de responsável
        $familia->definirResponsavel($filho->fresh());
        $this->assertSame($filho->id, $familia->fresh()->responsavel_id);
        $this->assertNull($mae->fresh()->parentesco);
    }

    public function test_perfil_consulta_ve_mas_nao_edita(): void
    {
        $consulta = User::create(['name' => 'Consulta', 'email' => 'c@demo.gov.br', 'password' => 'segredo123']);
        $consulta->assignRole('consulta');
        tenancy()->end();

        $this->actingAs($consulta)->get('http://demo.localhost/app/pessoas')->assertOk();
        $this->actingAs($consulta)->get('http://demo.localhost/app/pessoas/create')->assertForbidden();
        $this->actingAs($consulta)->get('http://demo.localhost/app/familias/create')->assertForbidden();
    }
}
