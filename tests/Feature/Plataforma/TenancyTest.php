<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Modulos\Modulos;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RecriaBanco;

    private function criarOrgao(string $id, array $modulos = []): Tenant
    {
        return app(CriarOrgao::class)(
            ['id' => $id, 'nome' => "Prefeitura {$id}", 'cor_primaria' => '#047857'],
            "{$id}.localhost",
            $modulos,
            ['name' => "Admin {$id}", 'email' => "admin@{$id}.gov.br", 'password' => 'segredo123'],
        );
    }

    public function test_provisiona_schema_dominio_licencas_e_administrador(): void
    {
        $tenant = $this->criarOrgao('ico', ['assistencia-social']);

        $this->assertNotEmpty(DB::select("select 1 from information_schema.schemata where schema_name = 'tenant_ico'"));
        $this->assertSame('ico.localhost', $tenant->domains()->value('domain'));
        $this->assertSame('#047857', $tenant->fresh()->cor_primaria);

        $tenant->run(function () {
            $admin = User::where('email', 'admin@ico.gov.br')->firstOrFail();
            $this->assertTrue($admin->hasRole('administrador'));
            $this->assertTrue($admin->can('usuarios.gerenciar'));
        });
    }

    public function test_dados_de_um_orgao_nao_sao_visiveis_em_outro(): void
    {
        $a = $this->criarOrgao('orgao_a');
        $b = $this->criarOrgao('orgao_b');

        $a->run(fn () => User::create(['name' => 'Servidor A', 'email' => 'servidor@a.gov.br', 'password' => 'x12345678']));

        $b->run(function () {
            $this->assertNull(User::where('email', 'servidor@a.gov.br')->first());
            $this->assertSame(['admin@orgao_b.gov.br'], User::pluck('email')->all());
        });

        // Usuários de órgãos não vazam para o schema central
        $this->assertSame(0, User::count());
    }

    public function test_licenca_de_modulo_e_por_orgao(): void
    {
        $com = $this->criarOrgao('com_social', ['assistencia-social']);
        $sem = $this->criarOrgao('sem_social');

        $com->run(fn () => $this->assertTrue(Modulos::habilitado('assistencia-social')));
        $sem->run(fn () => $this->assertFalse(Modulos::habilitado('assistencia-social')));
        $sem->run(fn () => $this->assertTrue(Modulos::habilitado('core')));

        // Licença vencida deixa de valer
        $com->modulos()->update(['valido_ate' => now()->subDay()]);
        $com->refresh()->run(fn () => $this->assertFalse(Modulos::habilitado('assistencia-social')));
    }

    public function test_barreiras_de_dominio(): void
    {
        $this->criarOrgao('demo');

        $this->get('http://localhost/admin/login')->assertOk();
        $this->get('http://localhost/app/login')->assertNotFound();      // painel do órgão no domínio central
        $this->get('http://demo.localhost/app/login')->assertOk()->assertSee('Prefeitura demo');
        $this->get('http://demo.localhost/admin/login')->assertNotFound(); // painel da plataforma no domínio do órgão
        $this->get('http://inexistente.localhost/app/login')->assertNotFound();
    }

    public function test_assets_do_painel_do_orgao_apontam_para_public(): void
    {
        $this->criarOrgao('demo');

        $html = $this->get('http://demo.localhost/app/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('/tenancy/assets/', $html);
        $this->assertMatchesRegularExpression('#href="http://demo\.localhost/css/filament/filament/app\.css#', $html);
        $this->assertFileExists(public_path('css/filament/filament/app.css'));
    }

    public function test_credenciais_so_valem_no_proprio_orgao(): void
    {
        $a = $this->criarOrgao('orgao_a');
        $this->criarOrgao('orgao_b');

        tenancy()->initialize($a);

        $this->assertFalse(auth()->attempt(['email' => 'admin@orgao_b.gov.br', 'password' => 'segredo123']));
        $this->assertGuest();

        $this->assertTrue(auth()->attempt(['email' => 'admin@orgao_a.gov.br', 'password' => 'segredo123']));
        $this->assertSame('admin@orgao_a.gov.br', auth()->user()->email);
    }

    public function test_usuario_inativo_ou_orgao_inativo_nao_acessa_painel(): void
    {
        $tenant = $this->criarOrgao('orgao_a');
        tenancy()->initialize($tenant);
        $painel = Filament::getPanel('app');

        $user = User::first();
        $this->assertTrue($user->canAccessPanel($painel));

        $user->update(['ativo' => false]);
        $this->assertFalse($user->fresh()->canAccessPanel($painel));

        $user->update(['ativo' => true]);
        $tenant->update(['ativo' => false]);
        $this->assertFalse($user->fresh()->canAccessPanel($painel));
    }
}
