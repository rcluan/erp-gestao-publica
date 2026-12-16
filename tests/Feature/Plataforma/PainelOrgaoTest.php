<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Models\Tenant;
use App\Models\Unidade;
use App\Models\User;
use App\Rules\Cpf;
use Illuminate\Auth\Events\Login;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RecriaBanco;
use Tests\Fixtures\RecursoSocialFalso;
use Tests\TestCase;

class PainelOrgaoTest extends TestCase
{
    use RecriaBanco;

    private function orgao(string $id, array $modulos = []): Tenant
    {
        return app(CriarOrgao::class)(
            ['id' => $id, 'nome' => "Prefeitura {$id}"], "{$id}.localhost", $modulos,
            ['name' => 'Admin', 'email' => "admin@{$id}.gov.br", 'password' => 'segredo123'],
        );
    }

    public function test_administrador_acessa_telas_do_nucleo(): void
    {
        $tenant = $this->orgao('demo');
        $admin = $tenant->run(fn () => User::first());

        foreach (['/app', '/app/users', '/app/users/create', '/app/unidades', '/app/unidades/create', '/app/auditoria'] as $url) {
            $this->actingAs($admin)->get("http://demo.localhost{$url}")->assertOk();
        }
    }

    public function test_tecnico_nao_acessa_administracao(): void
    {
        $tenant = $this->orgao('demo');
        $tecnico = $tenant->run(function () {
            $u = User::create(['name' => 'Técnica', 'email' => 'tec@demo.gov.br', 'password' => 'segredo123']);
            $u->assignRole('tecnico');

            return $u;
        });

        $this->actingAs($tecnico)->get('http://demo.localhost/app')->assertOk();
        foreach (['/app/users', '/app/unidades', '/app/auditoria'] as $url) {
            $this->actingAs($tecnico)->get("http://demo.localhost{$url}")->assertForbidden();
        }
    }

    public function test_recurso_de_modulo_bloqueado_sem_licenca(): void
    {
        $com = $this->orgao('com_licenca', ['assistencia-social']);
        $sem = $this->orgao('sem_licenca');

        $com->run(function () {
            $this->actingAs(User::first());
            $this->assertTrue(RecursoSocialFalso::canViewAny());
        });

        $sem->run(function () {
            $this->actingAs(User::first());
            $this->assertFalse(RecursoSocialFalso::canViewAny());
            $this->assertFalse(RecursoSocialFalso::canCreate());
            $this->assertSame('Módulo não contratado por este órgão.', RecursoSocialFalso::getAuthorizationResponse('viewAny')->message());
        });
    }

    public function test_permissoes_do_modulo_so_valem_com_licenca(): void
    {
        $this->orgao('semsocial')->run(function () {
            $admin = User::first();
            $this->assertTrue(Permission::where('name', 'social.prontuario.visualizar')->exists());
            $this->assertFalse($admin->can('social.prontuario.visualizar'));
        });

        $this->orgao('comsocial', ['assistencia-social'])->run(function () {
            $this->assertTrue(User::first()->can('social.prontuario.visualizar'));
        });
    }

    public function test_alteracoes_geram_trilha_de_auditoria_sem_senha(): void
    {
        $this->orgao('demo')->run(function () {
            $admin = User::first();
            $this->actingAs($admin);

            $unidade = Unidade::create(['nome' => 'CRAS Centro', 'tipo' => 'cras']);
            $unidade->update(['nome' => 'CRAS Centro I']);
            $admin->update(['password' => 'novaSenha123']);

            $audits = Audit::where('auditable_type', Unidade::class)->orderBy('id')->get();
            $this->assertSame(['created', 'updated'], $audits->pluck('event')->all());
            $this->assertSame('CRAS Centro I', $audits[1]->new_values['nome']);
            $this->assertSame($admin->id, $audits[1]->user_id);

            foreach (Audit::where('auditable_type', User::class)->get() as $audit) {
                $this->assertArrayNotHasKey('password', $audit->old_values + $audit->new_values);
            }
        });
    }

    public function test_login_registra_ultimo_acesso(): void
    {
        $this->orgao('demo')->run(function () {
            $admin = User::first();
            event(new Login('web', $admin, false));
            $this->assertNotNull($admin->fresh()->ultimo_acesso_em);
        });
    }

    public function test_validacao_de_cpf(): void
    {
        $this->assertTrue(Cpf::valido('529.982.247-25'));
        $this->assertFalse(Cpf::valido('529.982.247-24'));
        $this->assertFalse(Cpf::valido('111.111.111-11'));
    }
}
