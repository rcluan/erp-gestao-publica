<?php

namespace Modules\Frota\Tests\Feature;

use App\Actions\CriarOrgao;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Modulos\Modulos;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Filament\Resources\Motoristas\MotoristaResource;
use Modules\Frota\Filament\Resources\Rotas\RotaResource;
use Modules\Frota\Filament\Resources\Veiculos\VeiculoResource;
use Modules\Frota\Filament\Resources\Viagens\Pages\CreateViagem;
use Modules\Frota\Filament\Resources\Viagens\ViagemResource;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Models\Rota;
use Modules\Frota\Models\Veiculo;
use Modules\Frota\Models\Viagem;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

class FrotaTest extends TestCase
{
    use RecriaBanco;

    private Veiculo $veiculo;

    private Motorista $motorista;

    private function orgao(string $id, array $licencas): Tenant
    {
        $tenant = app(CriarOrgao::class)(['id' => $id, 'nome' => "Órgão {$id}"], "{$id}.localhost", $licencas,
            ['name' => 'Admin', 'email' => "admin@{$id}.gov.br", 'password' => 'segredo123']);
        tenancy()->initialize($tenant);
        Filament::setCurrentPanel('app');
        $this->actingAs(User::first());

        return $tenant;
    }

    private function comFrota(): void
    {
        $this->orgao('frota', ['frota']);
        $this->veiculo = Veiculo::create(['placa' => 'ABC1D23', 'descricao' => 'Gol', 'tipo' => 'automovel', 'capacidade' => 5]);
        $this->motorista = Motorista::create(['nome' => 'Raimundo', 'cnh_categoria' => 'B', 'cnh_validade' => now()->addYear()]);
    }

    private function viagem(array $extra = []): Viagem
    {
        return app(AgendaFrota::class)->salvar([
            'finalidade' => 'administrativa', 'motivo' => 'Reunião', 'origem' => 'Sede', 'destino' => 'Fortaleza',
            'saida_em' => '2027-03-10 06:00', 'retorno_previsto_em' => '2027-03-10 18:00',
            'veiculo_id' => $this->veiculo->id, 'motorista_id' => $this->motorista->id, ...$extra,
        ]);
    }

    private function assertRecusa(callable $acao, string $campo): void
    {
        try {
            $acao();
            $this->fail("Aceito, esperava erro em {$campo}");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($campo, $e->errors());
        }
    }

    public function test_agenda_recusa_choque_de_veiculo_e_condutor(): void
    {
        $this->comFrota();
        $primeira = $this->viagem();
        $outroCarro = Veiculo::create(['placa' => 'XYZ9A88', 'descricao' => 'Spin', 'tipo' => 'automovel', 'capacidade' => 7]);
        $outroMotorista = Motorista::create(['nome' => 'Cícero']);

        $this->assertRecusa(fn () => $this->viagem(['saida_em' => '2027-03-10 17:00', 'retorno_previsto_em' => '2027-03-10 22:00', 'motorista_id' => $outroMotorista->id]), 'veiculo_id');
        $this->assertRecusa(fn () => $this->viagem(['veiculo_id' => $outroCarro->id]), 'motorista_id');

        // encostadas (retorno = saída da próxima) não conflitam; cancelada libera a agenda
        $this->viagem(['saida_em' => '2027-03-10 18:00', 'retorno_previsto_em' => '2027-03-10 20:00']);
        $primeira->update(['situacao' => 'cancelada']);
        $this->viagem(['saida_em' => '2027-03-10 07:00', 'retorno_previsto_em' => '2027-03-10 12:00']);
        $this->assertSame(3, Viagem::count());

        // editar a própria viagem não conflita com ela mesma
        $v = Viagem::where('situacao', 'agendada')->orderBy('saida_em')->first();
        app(AgendaFrota::class)->salvar(['destino' => 'Sobral'], $v);
        $this->assertSame('Sobral', $v->fresh()->destino);
    }

    public function test_agenda_valida_datas_lotacao_e_hodometro(): void
    {
        $this->comFrota();
        $this->assertRecusa(fn () => $this->viagem(['retorno_previsto_em' => '2027-03-10 05:00']), 'retorno_previsto_em');
        $this->assertRecusa(fn () => $this->viagem(['passageiros' => 6]), 'passageiros');
        $this->assertRecusa(fn () => $this->viagem(['situacao' => 'realizada']), 'km_retorno');
        $this->assertRecusa(fn () => $this->viagem(['km_saida' => 100, 'km_retorno' => 90]), 'km_retorno');

        $v = $this->viagem(['situacao' => 'realizada', 'km_saida' => 48210, 'km_retorno' => 48862]);
        $this->assertSame(652, $v->kmRodados());
    }

    public function test_formulario_mostra_choque_no_campo(): void
    {
        $this->comFrota();
        $this->viagem();

        Livewire::test(CreateViagem::class)
            ->fillForm(['finalidade' => 'saude', 'motivo' => 'TFD', 'origem' => 'Sede', 'destino' => 'Fortaleza',
                'saida_em' => '2027-03-10 10:00', 'retorno_previsto_em' => '2027-03-10 15:00', 'veiculo_id' => $this->veiculo->id, 'situacao' => 'agendada'])
            ->call('create')
            ->assertHasFormErrors(['veiculo_id']);
        $this->assertSame(1, Viagem::count());
    }

    public function test_rotas_de_modulo_nao_sao_editadas_na_frota(): void
    {
        $this->comFrota();
        $escolar = Rota::create(['finalidade' => 'escolar', 'codigo' => 'R1', 'nome' => 'Escolar']);
        $saude = Rota::create(['finalidade' => 'saude', 'codigo' => 'S1', 'nome' => 'Hemodiálise']);

        $this->assertTrue(RotaResource::canViewAny());
        $this->assertFalse(RotaResource::canEdit($escolar));
        $this->assertFalse(RotaResource::canDelete($escolar));
        $this->assertTrue(RotaResource::canEdit($saude));
        $this->assertNull(RotaResource::urlDaRota($escolar)); // órgão sem Educação: não abre em lugar nenhum

        tenant()->modulos()->create(['modulo' => 'educacao', 'ativo' => true]);
        tenant()->refresh();
        $this->assertStringContainsString('/app/rotas-escolares/', RotaResource::urlDaRota($escolar));
    }

    public function test_transporte_escolar_inclui_so_os_cadastros_da_frota(): void
    {
        $this->orgao('soedu', ['educacao' => ['transporte']]);
        $admin = User::first();

        $this->assertTrue(Modulos::habilitado('frota.cadastros'));
        $this->assertFalse(Modulos::habilitado('frota.rotas'));
        $this->assertFalse(Modulos::habilitado('frota'));
        $this->assertTrue(Modulos::emUso('frota'));
        $this->assertTrue($admin->can('frota.cadastros.gerenciar'));
        $this->assertFalse($admin->can('frota.viagens.gerenciar'));
        $this->assertTrue(VeiculoResource::canViewAny());
        $this->assertTrue(MotoristaResource::canCreate());
        $this->assertFalse(RotaResource::canViewAny());
        $this->assertFalse(ViagemResource::canViewAny());

        // sem o transporte escolar, nada da frota
        tenant()->modulos()->where('modulo', 'educacao')->update(['recursos' => json_encode([])]);
        tenant()->refresh();
        $this->assertFalse(Modulos::habilitado('frota.cadastros'));
        $this->assertFalse(VeiculoResource::canViewAny());
        $this->assertFalse(Modulos::emUso('frota'));
    }

    public function test_paginas_da_frota_abrem(): void
    {
        $this->comFrota();
        $rota = Rota::create(['finalidade' => 'saude', 'codigo' => 'S1', 'nome' => 'Hemodiálise', 'veiculo_id' => $this->veiculo->id]);
        $v = $this->viagem();
        tenancy()->end();

        foreach (['/app/frota/veiculos', '/app/frota/condutores', '/app/frota/rotas', '/app/frota/rotas/create', "/app/frota/rotas/{$rota->id}/edit",
            '/app/frota/viagens', '/app/frota/viagens/create', "/app/frota/viagens/{$v->id}/edit", '/app/perfis/create'] as $url) {
            $this->get("http://frota.localhost{$url}")->assertOk();
        }
    }
}
