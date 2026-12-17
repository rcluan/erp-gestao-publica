<?php

namespace Modules\Educacao\Database\Seeders;

use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Educacao\Actions\AlimentacaoEscolar;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Actions\TransporteEscolar;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Models\Componente;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Fornecedor;
use Modules\Educacao\Models\Genero;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Refeicao;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;
use Modules\Frota\Models\Motorista;
use Modules\Frota\Models\Veiculo;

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
            ['Nutricionista Demo', 'nutricionista@demo.local', 'nutricionista', $semed],
            ['Gestor do Transporte', 'transporte@demo.local', 'gestor_transporte', $semed],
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
        $this->transporte($ano, $rural, $central);
        $this->alimentacao($ano, [$central, $rural], $criados['nutricionista']);
    }

    private function transporte(AnoLetivo $ano, Escola $rural, Escola $central): void
    {
        $semed = Unidade::where('sigla', 'SEMED')->value('id');
        $onibus = Veiculo::create(['placa' => 'QRS1A23', 'descricao' => 'Marcopolo Volare W9 (Caminho da Escola)', 'tipo' => 'microonibus', 'capacidade' => 29, 'ano_fabricacao' => 2021, 'acessivel' => true, 'vistoria_validade' => now()->addMonths(4), 'unidade_id' => $semed]);
        $van = Veiculo::create(['placa' => 'PXT4B56', 'descricao' => 'Renault Master', 'tipo' => 'van', 'capacidade' => 15, 'ano_fabricacao' => 2017, 'propriedade' => 'terceirizado', 'empresa' => 'Transportes Sertão Ltda.', 'vistoria_validade' => now()->subDays(10), 'unidade_id' => $semed]);
        $joao = Motorista::create(['nome' => 'José Ribamar Alves', 'telefone' => '(88) 99999-1111', 'cnh_categoria' => 'D', 'cnh_validade' => now()->addYears(2), 'curso_escolar_validade' => now()->addYear()]);
        $antonio = Motorista::create(['nome' => 'Antônio Carlos Lima', 'telefone' => '(88) 99999-2222', 'vinculo' => 'terceirizado', 'cnh_categoria' => 'D', 'cnh_validade' => now()->addYear(), 'curso_escolar_validade' => now()->subMonths(2)]);

        $servico = app(TransporteEscolar::class);
        $r1 = $servico->criarRota(['ano_letivo_id' => $ano->id, 'codigo' => 'R01', 'nome' => 'Sítio Boa Vista — Riacho Fundo', 'turno' => 'matutino', 'zona' => 'rural', 'unidade_id' => $semed, 'dias_semana' => [1, 2, 3, 4, 5], 'veiculo_id' => $onibus->id, 'motorista_id' => $joao->id, 'km_diario' => 46, 'saida_prevista' => '06:10', 'itinerario' => "Riacho Fundo (06:10)\nVila São José (06:25)\nEMEIEF Sítio Boa Vista (06:50)", 'escolas' => [$rural->id]]);
        $r2 = $servico->criarRota(['ano_letivo_id' => $ano->id, 'codigo' => 'R02', 'nome' => 'Assentamento Esperança — Sede', 'turno' => 'vespertino', 'zona' => 'rural', 'unidade_id' => $semed, 'dias_semana' => [1, 2, 3, 4, 5], 'veiculo_id' => $van->id, 'motorista_id' => $antonio->id, 'km_diario' => 62, 'saida_prevista' => '11:30', 'escolas' => [$central->id]]);

        foreach (Matricula::where('escola_id', $rural->id)->where('utiliza_transporte', true)->where('situacao', 'cursando')->get() as $i => $m) {
            $servico->vincular($r1, $m, $i % 2 ? 'Vila São José' : 'Riacho Fundo');
            $m->aluno->pessoa->endereco()->firstOrCreate([], ['logradouro' => $i % 2 ? 'Vila São José' : 'Sítio Riacho Fundo', 'bairro' => 'Zona Rural', 'zona' => 'rural']);
        }
        // Aluno da sede que mora no assentamento: na rota R02; outro declarou transporte e ainda está sem rota
        $daSede = Matricula::where('escola_id', $central->id)->where('situacao', 'cursando')->orderBy('id')->take(2)->get();
        $servico->vincular($r2, $daSede[0], 'Assentamento Esperança — entrada');
        $daSede[1]->update(['utiliza_transporte' => true]);
    }

    private function alimentacao(AnoLetivo $ano, array $escolas, User $nutri): void
    {
        $ano->update(['pnae_valor_repassado' => 48000]);
        $g = fn ($nome, $un, $cat, $per = false) => Genero::create(['nome' => $nome, 'unidade' => $un, 'categoria' => $cat, 'perecivel' => $per]);
        $arroz = $g('Arroz branco tipo 1', 'kg', 'cereais');
        $feijao = $g('Feijão carioca', 'kg', 'cereais');
        $frango = $g('Frango (peito) congelado', 'kg', 'proteinas', true);
        $banana = $g('Banana prata', 'kg', 'hortifruti', true);
        $leite = $g('Leite integral UHT', 'l', 'laticinios', true);
        $macaxeira = $g('Macaxeira', 'kg', 'hortifruti', true);

        $coop = Fornecedor::create(['nome' => 'Cooperativa dos Agricultores Familiares do Vale', 'documento' => '12.345.678/0001-90', 'agricultura_familiar' => true, 'caf' => 'CE012345678901234']);
        $mercado = Fornecedor::create(['nome' => 'Comercial de Alimentos Central Ltda.', 'documento' => '98.765.432/0001-10']);

        $a = app(AlimentacaoEscolar::class);
        $compras = [
            [$arroz, 400, 2400, $mercado], [$feijao, 200, 1700, $mercado], [$frango, 150, 2250, $mercado], [$leite, 300, 1500, $mercado],
            [$banana, 250, 1250, $coop], [$macaxeira, 300, 900, $coop],
        ];
        foreach ($compras as [$genero, $qtd, $valor, $fornecedor]) {
            $a->entrada($nutri, ['escola_id' => null, 'genero_id' => $genero->id, 'quantidade' => $qtd, 'valor_total' => $valor, 'fonte' => 'pnae',
                'fornecedor_id' => $fornecedor->id, 'documento' => 'NF '.random_int(1000, 9999), 'data' => now()->subDays(20)->toDateString(),
                'validade' => $genero->perecivel ? now()->addDays($genero->id === $banana->id ? 7 : 60)->toDateString() : now()->addYear()->toDateString()]);
        }
        foreach ($escolas as $escola) {
            foreach ([[$arroz, 120], [$feijao, 60], [$frango, 50], [$banana, 80], [$macaxeira, 90], [$leite, 100]] as [$genero, $qtd]) {
                $a->transferir($nutri, null, $escola->id, $genero->id, $qtd, now()->subDays(15)->toDateString(), 'Guia '.$escola->id.$genero->id);
            }
            $a->saida($nutri, $escola->id, $arroz->id, 35, 'consumo', now()->subDays(3)->toDateString());
            $a->saida($nutri, $escola->id, $banana->id, 4, 'perda', now()->subDays(2)->toDateString(), 'Maturação excessiva');
        }

        $cardapio = Cardapio::create(['nome' => 'Cardápio — ensino fundamental (parcial)', 'publico' => 'Ensino fundamental, período parcial',
            'inicio' => now()->startOfMonth(), 'fim' => now()->endOfMonth(), 'nutricionista_id' => $nutri->id,
            'observacoes' => 'Alunos com intolerância à lactose: substituir o leite por suco de fruta natural.']);
        $preparacoes = [
            1 => ['Arroz, feijão e frango desfiado com salada', 'Banana'], 2 => ['Macaxeira cozida com carne moída', 'Mingau de leite com aveia'],
            3 => ['Baião de dois com frango', 'Suco de goiaba'], 4 => ['Sopa de feijão com legumes', 'Banana'], 5 => ['Galinhada com cenoura', 'Bolo de macaxeira'],
        ];
        foreach ($preparacoes as $dia => [$principal, $lanche]) {
            $cardapio->itens()->create(['dia_semana' => $dia, 'refeicao' => 'almoco', 'preparacao' => $principal]);
            $cardapio->itens()->create(['dia_semana' => $dia, 'refeicao' => 'lanche_manha', 'preparacao' => $lanche]);
        }

        foreach ($escolas as $escola) {
            $alunos = Matricula::where('escola_id', $escola->id)->where('situacao', 'cursando')->count();
            foreach (collect(range(10, 1))->map(fn ($i) => now()->subDays($i))->filter->isWeekday() as $dia) {
                Refeicao::create(['escola_id' => $escola->id, 'data' => $dia, 'refeicao' => 'almoco', 'quantidade' => max(1, $alunos - random_int(0, 1)), 'user_id' => $nutri->id]);
            }
        }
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
