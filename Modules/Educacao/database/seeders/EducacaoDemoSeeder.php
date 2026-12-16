<?php

namespace Modules\Educacao\Database\Seeders;

use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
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
            $gestao->matricular(['aluno_id' => $aluno->id, 'escola_id' => $central->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $turma->id, 'utiliza_transporte' => false, 'data_matricula' => $ano->inicio->toDateString()]);
        }

        $nomes = ['Lucas Andrade', 'Beatriz Costa', 'Gabriel Lima', 'Larissa Rocha', 'Pedro Henrique Sousa', 'Maria Eduarda Alves', 'Davi Pereira', 'Sofia Martins'];
        foreach ($nomes as $i => $nome) {
            $turma = array_values($turmas)[$i % 3];
            $idade = ['4A' => 9, '9A' => 14, 'PRE' => 5][array_search($turma, $turmas, true)];
            $pessoa = Pessoa::create(['nome' => $nome, 'data_nascimento' => now()->subYears($idade)->subDays(30 * $i), 'sexo' => $i % 2 ? 'F' : 'M', 'raca_cor' => 'parda', 'nome_mae' => 'Mãe de '.$nome]);
            $aluno = Aluno::create(['pessoa_id' => $pessoa->id, 'restricoes_alimentares' => $i === 2 ? 'Intolerância à lactose' : null]);
            $gestao->matricular(['aluno_id' => $aluno->id, 'escola_id' => $turma->escola_id, 'ano_letivo_id' => $ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $i === 7 ? null : $turma->id, 'utiliza_transporte' => $turma->escola_id === $rural->id, 'data_matricula' => $ano->inicio->toDateString()]);
        }

        $this->diario($ano, $turmas, $criados['gestor_educacao']);
    }

    /** Últimas semanas de chamada e notas dos períodos encerrados (dados realistas para a PoC). */
    private function diario(AnoLetivo $ano, array $turmas, User $quem): void
    {
        mt_srand(2026);
        $diario = app(Diario::class);
        $hoje = now()->startOfDay();
        $dias = collect(range(27, 0))->map(fn ($i) => $hoje->copy()->subDays($i))
            ->filter(fn ($d) => $d->isWeekday() && $d->betweenIncluded($ano->inicio, $ano->fim));
        // Um aluno beneficiário do Bolsa Família falta com frequência (aparece nos alertas)
        $faltoso = Matricula::where('turma_id', $turmas['4A']->id)
            ->whereHas('aluno', fn ($q) => $q->where('beneficiario_bolsa_familia', true))->value('id');

        foreach ($turmas as $turma) {
            $conceitual = $turma->serie->avaliacao_conceitual;
            $componentes = $conceitual ? collect([null]) : $turma->serie->componentes()->whereIn('nome', ['Língua Portuguesa', 'Matemática'])->pluck('edu_componentes.id');
            $matriculas = Matricula::where('turma_id', $turma->id)->where('situacao', 'cursando')->pluck('id');

            foreach ($dias as $dia) {
                foreach ($componentes as $componente) {
                    $presencas = $matriculas->mapWithKeys(fn ($id) => [$id => mt_rand(1, 100) > ($id === $faltoso ? 45 : 6)])->all();
                    $justificadas = collect($presencas)->reject()->map(fn () => mt_rand(1, 100) <= 25)->all();
                    $diario->registrarAula($quem, $turma, $componente, $dia->toDateString(), $presencas, $justificadas, 2,
                        $componente ? 'Conteúdo da aula de '.$dia->format('d/m') : 'Rotina, roda de conversa e atividades lúdicas');
                }
            }

            // Notas/pareceres dos períodos já encerrados
            foreach ($ano->periodos()->whereDate('fim', '<', $hoje)->get() as $periodo) {
                $todos = $conceitual ? collect([null]) : $turma->serie->componentes()->pluck('edu_componentes.id');
                foreach ($todos as $componente) {
                    $diario->lancarNotas($quem, $turma, $componente, $periodo, $matriculas->mapWithKeys(fn ($id) => [$id => $conceitual
                        ? ['parecer' => 'Participa das atividades, interage bem com os colegas e demonstra avanço na linguagem oral.']
                        : ['nota' => $id === $faltoso ? mt_rand(30, 60) / 10 : mt_rand(55, 100) / 10]])->all());
                }
            }
        }
    }
}
