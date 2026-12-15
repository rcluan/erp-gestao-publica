<?php

namespace Tests\Feature\Plataforma;

use App\Filament\Admin\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Admin\Resources\Tenants\Pages\EditTenant;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

class AdminOrgaosTest extends TestCase
{
    use RecriaBanco;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@plataforma.local', 'password' => 'password']));
    }

    public function test_cria_orgao_pelo_painel_da_plataforma(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm([
                'nome' => 'Prefeitura Municipal de Icó',
                'id' => 'ico',
                'tipo' => 'prefeitura',
                'uf' => 'CE',
                'dominio' => 'ico.localhost',
                'cor_primaria' => '#b91c1c',
                'modulos_licenciados' => ['assistencia-social'],
                'admin' => ['name' => 'Gestor Icó', 'email' => 'gestor@ico.ce.gov.br', 'password' => 'senhaforte1'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tenant = Tenant::findOrFail('ico');
        $this->assertSame('#b91c1c', $tenant->cor_primaria);
        $this->assertTrue($tenant->temModulo('assistencia-social'));
        $tenant->run(fn () => $this->assertTrue(User::where('email', 'gestor@ico.ce.gov.br')->first()->hasRole('administrador')));
    }

    public function test_identificador_invalido_e_rejeitado(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm(['nome' => 'X', 'id' => 'Com Espaço', 'dominio' => 'x.localhost',
                'admin' => ['name' => 'a', 'email' => 'a@a.com', 'password' => 'senhaforte1']])
            ->call('create')
            ->assertHasFormErrors(['id']);

        $this->assertSame(0, Tenant::count());
    }

    public function test_editar_licencas_desativa_sem_apagar_historico(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm(['nome' => 'Câmara', 'id' => 'camara', 'tipo' => 'camara', 'dominio' => 'camara.localhost',
                'modulos_licenciados' => ['assistencia-social', 'protocolo'],
                'admin' => ['name' => 'a', 'email' => 'a@camara.gov.br', 'password' => 'senhaforte1']])
            ->call('create')->assertHasNoFormErrors();

        Livewire::test(EditTenant::class, ['record' => 'camara'])
            ->fillForm(['modulos_licenciados' => ['protocolo']])
            ->call('save')->assertHasNoFormErrors();

        $tenant = Tenant::find('camara');
        $this->assertSame(['protocolo'], $tenant->modulosAtivos());
        $this->assertSame(2, $tenant->modulos()->count());
    }
}
