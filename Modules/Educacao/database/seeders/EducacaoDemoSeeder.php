<?php

namespace Modules\Educacao\Database\Seeders;

use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;

/** Dados fictícios de educação para o órgão de demonstração (PoC). Roda no schema do tenant. */
class EducacaoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $semed = Unidade::create(['nome' => 'Secretaria Municipal de Educação', 'sigla' => 'SEMED', 'tipo' => 'secretaria']);

        $ano = AnoLetivo::create(['ano' => now()->year, 'inicio' => now()->startOfYear()->addMonth()->addDays(4), 'fim' => now()->endOfYear()->subDays(10), 'situacao' => 'aberto']);
        $ano->gerarPeriodos();

        $central = Escola::create(['nome' => 'EMEF Professora Maria das Dores', 'codigo_inep' => '23000001', 'zona' => 'urbana']);
        $rural = Escola::create(['nome' => 'EMEIEF Sítio Boa Vista', 'codigo_inep' => '23000002', 'zona' => 'rural']);
        $central->endereco()->create(['logradouro' => 'Av. Principal', 'numero' => '500', 'bairro' => 'Centro', 'zona' => 'urbana']);
        $rural->endereco()->create(['logradouro' => 'Sítio Boa Vista', 'bairro' => 'Zona Rural', 'zona' => 'rural']);

        $serie = fn (string $nome) => Serie::where('nome', $nome)->value('id');
        $turmas = [
            '4A' => Turma::create(['escola_id' => $central->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $serie('4º ano'), 'nome' => '4º ano A', 'turno' => 'matutino', 'vagas' => 30]),
            '9A' => Turma::create(['escola_id' => $central->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $serie('9º ano'), 'nome' => '9º ano A', 'turno' => 'vespertino', 'vagas' => 35]),
            'PRE' => Turma::create(['escola_id' => $rural->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $serie('Pré II'), 'nome' => 'Pré II', 'turno' => 'matutino', 'vagas' => 20]),
        ];

        // Usuários: gestora da rede, secretária da escola central e professora
        $criados = [];
        $usuarios = [
            ['Gestora da Educação', 'educacao@demo.local', 'gestor_educacao', $semed],
            ['Secretária Escolar', 'secretaria@demo.local', 'secretaria_escolar', $central->unidade],
            ['Professora Demo', 'professora@demo.local', 'professor', $central->unidade],
        ];
        foreach ($usuarios as [$nome, $email, $perfil, $unidade]) {
            $u = User::create(['name' => $nome, 'email' => $email, 'password' => 'password', 'unidade_id' => $unidade->id]);
            $u->assignRole($perfil);
            $u->unidades()->attach($unidade);
            $criados[$perfil] = $u;
        }

        // Professora: regente do 4º ano e Matemática no 9º ano
        $turmas['4A']->professores()->create(['user_id' => $criados['professor']->id]);
        $turmas['9A']->professores()->create(['user_id' => $criados['professor']->id, 'componente_id' => Componente::where('nome', 'Matemática')->value('id')]);

        // Alunos: reaproveita os filhos da família demo do cadastro único + novos
        $gestao = app(GestaoMatricula::class);
        $mae = Pessoa::where('nome', 'Francisca Maria da Silva')->first();
        foreach (Pessoa::where('parentesco', 'filho')->get() as $filho) {
            $aluno = Aluno::create(['pessoa_id' => $filho->id, 'responsavel_id' => $mae?->id, 'responsavel_parentesco' => 'Mãe', 'beneficiario_bolsa_familia' => true]);
            $turma = $filho->idade() >= 12 ? $turmas['9A'] : $turmas['4A'];
            $gestao->matricular(['aluno_id' => $aluno->id, 'escola_id' => $central->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $turma->id, 'utiliza_transporte' => false]);
        }

        $nomes = ['Lucas Andrade', 'Beatriz Costa', 'Gabriel Lima', 'Larissa Rocha', 'Pedro Henrique Sousa', 'Maria Eduarda Alves', 'Davi Pereira', 'Sofia Martins'];
        foreach ($nomes as $i => $nome) {
            $turma = array_values($turmas)[$i % 3];
            $idade = ['4A' => 9, '9A' => 14, 'PRE' => 5][array_search($turma, $turmas, true)];
            $pessoa = Pessoa::create(['nome' => $nome, 'data_nascimento' => now()->subYears($idade)->subDays(30 * $i), 'sexo' => $i % 2 ? 'F' : 'M', 'raca_cor' => 'parda', 'nome_mae' => 'Mãe de '.$nome]);
            $aluno = Aluno::create(['pessoa_id' => $pessoa->id, 'restricoes_alimentares' => $i === 2 ? 'Intolerância à lactose' : null]);
            $gestao->matricular(['aluno_id' => $aluno->id, 'escola_id' => $turma->escola_id, 'ano_letivo_id' => $ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $i === 7 ? null : $turma->id, 'utiliza_transporte' => $turma->escola_id === $rural->id]);
        }
    }
}
