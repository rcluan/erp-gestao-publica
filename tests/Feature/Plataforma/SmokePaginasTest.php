<?php

namespace Tests\Feature\Plataforma;

use App\Actions\CriarOrgao;
use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Filament\Notifications\Notification;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

/**
 * Abre todas as páginas dos dois painéis com dados reais (inclusive relações e notificações).
 * Pega erros de renderização que testes de unidade não veem.
 */
class SmokePaginasTest extends TestCase
{
    use RecriaBanco;

    public function test_todas_as_paginas_da_plataforma_abrem(): void
    {
        app(CriarOrgao::class)(['id' => 'demo', 'nome' => 'Prefeitura demo'], 'demo.localhost', ['assistencia-social'],
            ['name' => 'A', 'email' => 'a@demo.gov.br', 'password' => 'segredo123']);

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@plataforma.local', 'password' => 'password']);
        Notification::make()->title('Teste')->sendToDatabase($admin); // sino com notificação não lida

        foreach (['/admin', '/admin/tenants', '/admin/tenants/create', '/admin/tenants/demo/edit'] as $url) {
            $this->actingAs($admin)->get("http://localhost{$url}")->assertOk();
        }
    }

    public function test_todas_as_paginas_do_orgao_abrem(): void
    {
        $tenant = app(CriarOrgao::class)(['id' => 'demo', 'nome' => 'Prefeitura demo'], 'demo.localhost', ['assistencia-social'],
            ['name' => 'Admin', 'email' => 'admin@demo.gov.br', 'password' => 'segredo123']);

        [$admin, $ids] = $tenant->run(function () {
            $unidade = Unidade::create(['nome' => 'CRAS', 'tipo' => 'cras']);
            $familia = Familia::create(['codigo_familiar' => '1']);
            $familia->endereco()->create(['bairro' => 'Centro']);
            $pessoa = Pessoa::create(['nome' => 'Maria', 'familia_id' => $familia->id]);
            $familia->definirResponsavel($pessoa);
            $pessoa->endereco()->create(['bairro' => 'Centro']);
            Pessoa::create(['nome' => 'Sem família']);

            return [User::first(), compact('unidade', 'familia', 'pessoa')];
        });

        $urls = [
            '/app', '/app/profile',
            '/app/users', '/app/users/create', "/app/users/{$admin->id}/edit",
            '/app/unidades', '/app/unidades/create', "/app/unidades/{$ids['unidade']->id}/edit",
            '/app/pessoas', '/app/pessoas/create', "/app/pessoas/{$ids['pessoa']->id}/edit",
            '/app/familias', '/app/familias/create', "/app/familias/{$ids['familia']->id}/edit",
            '/app/auditoria',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get("http://demo.localhost{$url}")->assertOk();
        }
    }
}
