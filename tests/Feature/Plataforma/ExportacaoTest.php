<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Actions\ExportarOrgao;
use App\Filament\Admin\Resources\Tenants\Pages\EditTenant;
use App\Jobs\ExportarOrgaoJob;
use App\Models\Pessoa;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;
use ZipArchive;

class ExportacaoTest extends TestCase
{
    use RecriaBanco;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = app(CriarOrgao::class)(
            ['id' => 'exp_teste', 'nome' => 'Prefeitura Exportação'], 'exp.localhost', ['assistencia-social'],
            ['name' => 'Admin', 'email' => 'admin@exp.gov.br', 'password' => 'segredo123'],
        );
        $this->tenant->run(fn () => Pessoa::create(['nome' => 'Ana, "a primeira"', 'cpf' => '52998224725']));
    }

    protected function tearDown(): void
    {
        File::delete(File::glob(storage_path('app/private/exportacoes/exp_teste_*')));
        File::deleteDirectory(storage_path('tenantexp_teste'));
        parent::tearDown();
    }

    public function test_pacote_tem_dados_abertos_sem_credenciais(): void
    {
        $zipPath = app(ExportarOrgao::class)($this->tenant);

        $this->assertStringStartsWith(hash_file('sha256', $zipPath), file_get_contents("{$zipPath}.sha256"));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath));
        foreach (['dump.sql', 'dicionario.json', 'orgao.json', 'LEIAME.txt', 'csv/pessoas.csv', 'csv/users.csv'] as $item) {
            $this->assertNotFalse($zip->locateName($item), "faltou {$item}");
        }
        $this->assertFalse($zip->locateName('csv/migrations.csv'));

        $pessoas = array_map('str_getcsv', explode("\n", trim($zip->getFromName('csv/pessoas.csv'))));
        $this->assertSame('Ana, "a primeira"', $pessoas[1][array_search('nome', $pessoas[0])]);

        $this->assertStringNotContainsString('password', strtok($zip->getFromName('csv/users.csv'), "\n"));
        $dump = $zip->getFromName('dump.sql');
        $this->assertStringNotContainsString('$2y$', $dump, 'hash de senha não pode ir no dump');
        $this->assertStringNotContainsString('transaction_timeout', $dump);
        $this->assertSame(['assistencia-social'], array_column(json_decode($zip->getFromName('orgao.json'), true)['licencas'], 'modulo'));
        $zip->close();
    }

    public function test_job_notifica_com_link_assinado_e_download_exige_login(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@plataforma.local', 'password' => 'password']);

        (new ExportarOrgaoJob($this->tenant->id, $admin->id))->handle(app(ExportarOrgao::class));

        $notificacao = $admin->notifications()->firstOrFail();
        $url = $notificacao->data['actions'][0]['url'];
        $this->assertStringContainsString('signature=', $url);

        $this->get($url)->assertRedirect('/admin/login');                               // visitante
        $this->actingAs($admin)->get($url)->assertOk()->assertDownload();                 // autenticado + assinado
        $this->actingAs($admin)->get(strtok($url, '?'))->assertForbidden();               // sem assinatura
        $this->actingAs($admin)->get('/admin/exportacoes/..%2F..%2F.env')->assertNotFound();
    }

    public function test_acao_do_painel_enfileira_exportacao(): void
    {
        Queue::fake();
        Filament::setCurrentPanel('admin');
        $this->actingAs($admin = User::create(['name' => 'A', 'email' => 'a@p.local', 'password' => 'password']));

        Livewire::test(EditTenant::class, ['record' => $this->tenant->id])->callAction('exportar');

        Queue::assertPushed(ExportarOrgaoJob::class, fn ($job) => $job->tenantId === 'exp_teste' && $job->solicitanteId === $admin->id);
    }
}
