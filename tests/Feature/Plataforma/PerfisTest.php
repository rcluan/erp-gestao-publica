<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Filament\App\Resources\Perfis\Pages\CreatePerfil;
use App\Filament\App\Resources\Perfis\Pages\EditPerfil;
use App\Filament\App\Resources\Perfis\PerfilResource;
use App\Models\Perfil;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Modulos\Acesso;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

/** Perfis de acesso editáveis pelo órgão. */
class PerfisTest extends TestCase
{
    use RecriaBanco;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        // Educação contratada sem a alimentação escolar
        $this->tenant = app(CriarOrgao::class)(['id' => 'perf', 'nome' => 'Prefeitura Perf'], 'perf.localhost',
            ['educacao' => ['diario', 'transporte']], ['name' => 'Admin', 'email' => 'admin@perf.gov.br', 'password' => 'segredo123']);
        tenancy()->initialize($this->tenant);
        Filament::setCurrentPanel('app');
        $this->actingAs(User::first());
    }

    public function test_cria_perfil_so_com_permissoes_contratadas(): void
    {
        Livewire::test(CreatePerfil::class)
            ->assertFormFieldExists('grupos.educacao__transporte')
            ->assertFormFieldDoesNotExist('grupos.educacao__alimentacao')
            ->assertFormFieldDoesNotExist('grupos.assistencia_social__nucleo')
            ->fillForm([
                'rotulo' => 'Coordenação pedagógica',
                'grupos' => [
                    'educacao__nucleo' => ['edu.alunos.visualizar'],
                    'educacao__diario' => ['edu.diario.todas'],
                    // forjado: funcionalidade não contratada é ignorada
                    'educacao__alimentacao' => ['edu.alimentacao.gerenciar'],
                ],
            ])
            ->call('create')->assertHasNoFormErrors();

        $perfil = Perfil::where('rotulo', 'Coordenação pedagógica')->sole();
        $this->assertSame('coordenacao_pedagogica', $perfil->name);
        $this->assertEqualsCanonicalizing(['edu.alunos.visualizar', 'edu.diario.todas'], $perfil->permissions->pluck('name')->all());
        $this->assertTrue($perfil->audits()->where('event', 'sync')->exists());
    }

    public function test_edicao_preserva_permissoes_de_funcionalidade_desligada(): void
    {
        $nutri = Perfil::findByName('nutricionista');
        $this->assertTrue($nutri->hasPermissionTo('edu.alimentacao.gerenciar'));

        Livewire::test(EditPerfil::class, ['record' => $nutri->getKey()])
            ->fillForm(['rotulo' => 'Nutricionista', 'grupos' => ['educacao__nucleo' => ['edu.alunos.visualizar']]])
            ->call('save')->assertHasNoFormErrors();

        $nomes = $nutri->fresh()->permissions->pluck('name');
        $this->assertTrue($nomes->contains('edu.alimentacao.gerenciar'));   // escondida, mantida
        $this->assertFalse($nomes->contains('edu.rede.todas'));             // visível e desmarcada, removida
    }

    public function test_funcionalidade_desligada_nega_permissao_ate_ao_administrador(): void
    {
        $admin = User::first();
        $this->assertTrue($admin->hasPermissionTo('edu.alimentacao.gerenciar')); // tem no banco...
        $this->assertFalse($admin->can('edu.alimentacao.gerenciar'));            // ...mas não vale sem licença
        $this->assertTrue($admin->can('edu.transporte.gerenciar'));
    }

    public function test_sincronizacao_nao_sobrescreve_perfil_editado(): void
    {
        $professor = Perfil::findByName('professor');
        PerfilResource::salvarPermissoes($professor, ['edu.alunos.visualizar']);
        $professor->update(['rotulo' => 'Docente']);

        app(Acesso::class)->sincronizar();

        $professor = $professor->fresh();
        $this->assertSame('Docente', $professor->rotulo);
        $this->assertSame(['edu.alunos.visualizar'], $professor->permissions->pluck('name')->all());
        $this->assertSame(Perfil::count(), Perfil::distinct()->count('name'));
    }

    public function test_administrador_e_perfis_em_uso_nao_sao_excluidos(): void
    {
        $user = User::first();
        $vazio = Perfil::create(['name' => 'temporario', 'guard_name' => 'web', 'rotulo' => 'Temporário']);
        $professor = Perfil::findByName('professor');
        User::create(['name' => 'P', 'email' => 'p@perf.gov.br', 'password' => 'segredo123'])->assignRole('professor');

        $this->assertFalse($user->can('delete', Perfil::findByName('administrador')));
        $this->assertFalse($user->can('delete', $professor));
        $this->assertTrue($user->can('delete', $vazio));
    }

    public function test_perfis_de_modulos_nao_contratados_ficam_ocultos(): void
    {
        $outro = app(CriarOrgao::class)(['id' => 'semedu', 'nome' => 'Câmara'], 'semedu.localhost', [],
            ['name' => 'A', 'email' => 'a@camara.gov.br', 'password' => 'segredo123']);
        tenancy()->initialize($outro);

        $nomes = Perfil::disponiveis()->pluck('name');
        $this->assertTrue($nomes->contains('administrador'));
        $this->assertFalse($nomes->contains('professor'));
    }
}
