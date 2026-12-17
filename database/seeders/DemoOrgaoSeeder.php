<?php

namespace Database\Seeders;

use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Dados fictícios do órgão de demonstração (ambiente de PoC). Roda no schema do tenant. */
class DemoOrgaoSeeder extends Seeder
{
    public function run(): void
    {
        $semas = Unidade::create(['nome' => 'Secretaria de Assistência Social', 'sigla' => 'SEMAS', 'tipo' => 'secretaria']);
        $cras = Unidade::create(['nome' => 'CRAS Centro', 'tipo' => 'cras', 'parent_id' => $semas->id]);
        Unidade::create(['nome' => 'CREAS Municipal', 'sigla' => 'CREAS', 'tipo' => 'creas', 'parent_id' => $semas->id]);

        $tecnica = User::create([
            'name' => 'Assistente Social Demo', 'email' => 'tecnica@demo.local', 'password' => 'password',
            'cargo' => 'Assistente Social', 'unidade_id' => $cras->id,
        ]);
        $tecnica->assignRole('tecnico_suas');
        $tecnica->unidades()->attach($cras);

        $familia = Familia::create(['codigo_familiar' => '00000000001', 'renda_familiar_total' => 750, 'cadunico_atualizado_em' => now()->subMonths(8)]);
        $familia->endereco()->create(['logradouro' => 'Rua Projetada', 'numero' => '100', 'bairro' => 'Centro', 'zona' => 'urbana', 'cep' => '63100-000', 'municipio' => 'Crato', 'municipio_ibge' => '2304202', 'uf' => 'CE']);

        $responsavel = Pessoa::create(['nome' => 'Francisca Maria da Silva', 'cpf' => '529.982.247-25', 'nis' => '12345678901', 'data_nascimento' => '1988-04-12', 'sexo' => 'F', 'raca_cor' => 'parda', 'nome_mae' => 'Antônia da Silva']);
        $familia->definirResponsavel($responsavel);

        foreach ([['João Pedro da Silva', '2012-09-03', 'M'], ['Ana Clara da Silva', '2016-01-20', 'F']] as [$nome, $nasc, $sexo]) {
            Pessoa::create(['nome' => $nome, 'data_nascimento' => $nasc, 'sexo' => $sexo, 'raca_cor' => 'parda', 'nome_mae' => 'Francisca Maria da Silva', 'familia_id' => $familia->id, 'parentesco' => 'filho', 'municipio_nascimento_ibge' => '2304202']);
        }
    }
}
