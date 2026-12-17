<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use App\Actions\CriarOrgao;
use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\Tenant;
use App\Models\Unidade;
use App\Models\User;
use Filament\Facades\Filament;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

/** Órgão com licença do SUAS (e da Frota, para as visitas), tenancy inicializada e duas unidades. */
abstract class SocialTestCase extends TestCase
{
    use RecriaBanco;

    protected Tenant $tenant;

    protected User $admin;

    protected Unidade $cras;

    protected Unidade $creas;

    protected function licencas(): array
    {
        return ['assistencia-social', 'frota'];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = app(CriarOrgao::class)(
            ['id' => 'suas', 'nome' => 'Prefeitura SUAS'], 'suas.localhost', $this->licencas(),
            ['name' => 'Admin', 'email' => 'admin@suas.gov.br', 'password' => 'segredo123'],
        );
        tenancy()->initialize($this->tenant);
        Filament::setCurrentPanel('app');

        $this->admin = User::first();
        $this->actingAs($this->admin);

        $this->cras = Unidade::create(['nome' => 'CRAS Centro', 'tipo' => 'cras']);
        $this->creas = Unidade::create(['nome' => 'CREAS', 'tipo' => 'creas']);
    }

    protected function usuario(string $perfil, Unidade $unidade, string $nome = 'Técnica'): User
    {
        $u = User::create(['name' => $nome, 'email' => uniqid().'@suas.gov.br', 'password' => 'segredo123', 'unidade_id' => $unidade->id]);
        $u->assignRole($perfil);

        return $u;
    }

    /** Família com responsável e um filho. */
    protected function familia(string $responsavel = 'Maria Souza', ?string $bairro = 'Centro'): Familia
    {
        $familia = Familia::create([]);
        if ($bairro) {
            $familia->endereco()->create(['logradouro' => 'Rua A', 'numero' => '1', 'bairro' => $bairro, 'municipio' => 'Crato', 'uf' => 'CE']);
        }
        $familia->definirResponsavel(Pessoa::create(['nome' => $responsavel, 'data_nascimento' => '1985-01-01']));
        Pessoa::create(['nome' => "Filho de {$responsavel}", 'data_nascimento' => '2015-05-05', 'familia_id' => $familia->id, 'parentesco' => 'filho']);

        return $familia->fresh();
    }
}
