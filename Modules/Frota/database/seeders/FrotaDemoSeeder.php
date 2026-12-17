<?php

namespace Modules\Frota\Database\Seeders;

use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Frota\Actions\AgendaFrota;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Models\Rota;
use Modules\Frota\Models\Veiculo;

/** Frota da demonstração usada por outras secretarias (roda depois do demo da Educação). */
class FrotaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $sead = Unidade::create(['nome' => 'Secretaria de Administração', 'sigla' => 'SEAD', 'tipo' => 'secretaria']);
        $sms = Unidade::create(['nome' => 'Secretaria Municipal de Saúde', 'sigla' => 'SMS', 'tipo' => 'secretaria']);
        $semas = Unidade::where('sigla', 'SEMAS')->value('id');

        $u = User::create(['name' => 'Francisco Gestor da Frota', 'email' => 'frota@demo.local', 'password' => 'password', 'unidade_id' => $sead->id]);
        $u->assignRole('gestor_frota');

        $gol = Veiculo::create(['placa' => 'SBC2D34', 'descricao' => 'VW Gol 1.0', 'tipo' => 'automovel', 'capacidade' => 5, 'ano_fabricacao' => 2020, 'unidade_id' => $sead->id]);
        $spin = Veiculo::create(['placa' => 'RTE7F81', 'descricao' => 'Chevrolet Spin (TFD)', 'tipo' => 'automovel', 'capacidade' => 7, 'ano_fabricacao' => 2022, 'unidade_id' => $sms->id, 'acessivel' => true]);
        $vanSaude = Veiculo::create(['placa' => 'QWE5G67', 'descricao' => 'Fiat Ducato (hemodiálise)', 'tipo' => 'van', 'capacidade' => 16, 'ano_fabricacao' => 2019, 'propriedade' => 'locado', 'empresa' => 'Locadora Cariri Ltda.', 'unidade_id' => $sms->id]);

        $raimundo = Motorista::create(['nome' => 'Raimundo Nonato Sousa', 'telefone' => '(88) 99999-3333', 'cnh_categoria' => 'D', 'cnh_validade' => now()->addYears(3)]);
        $cicero = Motorista::create(['nome' => 'Cícero Bezerra', 'telefone' => '(88) 99999-4444', 'cnh_categoria' => 'B', 'cnh_validade' => now()->subMonth()]);

        Rota::create(['finalidade' => 'saude', 'codigo' => 'S01', 'nome' => 'Hemodiálise — Hospital Regional (Sobral)', 'unidade_id' => $sms->id,
            'turno' => 'matutino', 'dias_semana' => [2, 4, 6], 'veiculo_id' => $vanSaude->id, 'motorista_id' => $raimundo->id, 'km_diario' => 180, 'saida_prevista' => '04:30',
            'itinerario' => "Sede (04:30)\nDistrito de Lagoa (04:50)\nHospital Regional Norte (06:30)"]);
        Rota::create(['finalidade' => 'administrativa', 'codigo' => 'A01', 'nome' => 'Malote — Secretarias e Câmara', 'unidade_id' => $sead->id,
            'turno' => 'matutino', 'dias_semana' => [1, 2, 3, 4, 5], 'veiculo_id' => $gol->id, 'motorista_id' => $cicero->id, 'km_diario' => 12, 'saida_prevista' => '08:00']);

        $agenda = app(AgendaFrota::class);
        $agenda->salvar(['finalidade' => 'saude', 'unidade_id' => $sms->id, 'motivo' => 'TFD: consulta em oncologia (2 pacientes e acompanhantes)', 'origem' => 'Sede', 'destino' => 'Fortaleza — Hospital Haroldo Juaçaba',
            'saida_em' => now()->addDays(2)->setTime(3, 0), 'retorno_previsto_em' => now()->addDays(2)->setTime(20, 0), 'veiculo_id' => $spin->id, 'motorista_id' => $raimundo->id, 'passageiros' => 4]);
        $agenda->salvar(['finalidade' => 'social', 'unidade_id' => $semas, 'motivo' => 'Entrega de cestas básicas na zona rural', 'origem' => 'Sede', 'destino' => 'Assentamento Esperança',
            'saida_em' => now()->addDays(5)->setTime(8, 0), 'retorno_previsto_em' => now()->addDays(5)->setTime(12, 0), 'veiculo_id' => $gol->id]);
        $agenda->salvar(['finalidade' => 'administrativa', 'unidade_id' => $sead->id, 'motivo' => 'Reunião na APRECE', 'origem' => 'Sede', 'destino' => 'Fortaleza',
            'saida_em' => now()->subDays(6)->setTime(5, 0), 'retorno_previsto_em' => now()->subDays(6)->setTime(19, 0), 'veiculo_id' => $gol->id, 'motorista_id' => $raimundo->id,
            'passageiros' => 3, 'situacao' => 'realizada', 'km_saida' => 48210, 'km_retorno' => 48862]);
    }
}
