<?php

namespace Modules\Educacao\Tests\Feature;

use App\Models\Pessoa;
use Livewire\Livewire;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Educacenso\Coleta;
use Modules\Educacao\Educacenso\Critica;
use Modules\Educacao\Educacenso\Gerador;
use Modules\Educacao\Educacenso\Leiaute;
use Modules\Educacao\Filament\Pages\CensoEscolar;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;

class CensoEscolarTest extends EducacaoTestCase
{
    private Escola $escolaCenso;

    private Turma $turmaCenso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ano->update(['censo_data_referencia' => '2027-05-26']);
        $this->escolaCenso = $this->escola();
        $this->turmaCenso = $this->turma($this->escolaCenso);
    }

    private function matricular(string $nome, string $data, array $pessoa = []): Matricula
    {
        return app(GestaoMatricula::class)->matricular(['aluno_id' => $this->aluno($nome, $pessoa)->id, 'escola_id' => $this->escolaCenso->id,
            'ano_letivo_id' => $this->ano->id, 'serie_id' => $this->turmaCenso->serie_id, 'turma_id' => $this->turmaCenso->id, 'data_matricula' => $data]);
    }

    /** Deixa escola, turma, profissionais e um aluno sem nenhuma pendência de erro. */
    private function completar(): void
    {
        $municipio = ['cep' => '63100000', 'municipio_ibge' => '2304202', 'uf' => 'CE', 'zona' => 'urbana'];
        $this->escolaCenso->update(['codigo_inep' => '23000001']);
        $this->escolaCenso->endereco()->create(['logradouro' => 'Rua A', ...$municipio]);
        $this->turmaCenso->update(['horario_inicio' => '07:00', 'horario_fim' => '11:30', 'dias_semana' => [1, 2, 3, 4, 5]]);

        $prof = $this->profissional(nome: 'Rita Moura', extra: ['escolaridade' => 'superior']);
        $prof->pessoa->update(['cpf' => '529.982.247-25', 'sexo' => 'F', 'data_nascimento' => '1980-01-01', 'raca_cor' => 'parda', 'municipio_nascimento_ibge' => '2304202']);
        $prof->pessoa->endereco()->create(['logradouro' => 'Rua B', ...$municipio]);
        $prof->formacoes()->create(['nivel' => 'graduacao', 'curso' => 'Pedagogia', 'licenciatura' => true]);
        $this->turmaCenso->professores()->create(['profissional_id' => $prof->id, 'situacao_funcional' => 'concursado']);
        $this->escolaCenso->gestores()->create(['ano_letivo_id' => $this->ano->id, 'profissional_id' => $prof->id, 'cargo' => 'diretor',
            'criterio_acesso' => 'eleicao', 'situacao_funcional' => 'concursado']);

        foreach (Pessoa::whereNotIn('id', [$prof->pessoa_id])->get() as $p) {
            $p->update(['sexo' => 'M', 'data_nascimento' => '2017-03-01', 'raca_cor' => 'nao_declarada', 'municipio_nascimento_ibge' => '2304202', 'nome_mae' => 'Mãe']);
            $p->endereco()->updateOrCreate([], ['logradouro' => 'Rua C', ...$municipio]);
        }
    }

    public function test_coleta_considera_a_data_de_referencia(): void
    {
        $antes = $this->matricular('Antes', '2027-02-01');
        $this->matricular('Depois', '2027-06-01');
        $saiuAntes = $this->matricular('Saiu antes', '2027-02-01');
        $saiuAntes->update(['situacao' => 'transferido', 'data_saida' => '2027-05-10']);
        $saiuDepois = $this->matricular('Saiu depois', '2027-02-01');
        $saiuDepois->update(['situacao' => 'transferido', 'data_saida' => '2027-08-10']);

        $escola = app(Coleta::class)->coletar($this->ano)[0];

        $this->assertEqualsCanonicalizing([$antes->codigo, $saiuDepois->codigo], array_column($escola['matriculas'], 'codigo'));
        $this->assertSame(2, $escola['turmas'][0]['quantidade_alunos']);
        $this->assertSame('ef_4', $escola['turmas'][0]['etapa']);
        $this->assertSame('2027-05-26', $this->ano->dataReferenciaCenso()->toDateString());
        $this->ano->update(['censo_data_referencia' => null]);
        $this->assertSame('2027-05-26', $this->ano->fresh()->dataReferenciaCenso()->toDateString()); // última quarta de maio/2027
    }

    public function test_critica_aponta_o_que_o_educacenso_recusaria(): void
    {
        $m = $this->matricular('Aluno', '2027-02-01');
        $m->update(['utiliza_transporte' => true]);

        $msgs = app(Critica::class)->analisar(app(Coleta::class)->coletar($this->ano))->where('nivel', 'erro')->pluck('mensagem')->implode("\n");
        foreach (['Sem código INEP', 'Nenhum(a) diretor(a)', 'Sem horário', 'Nenhum docente', 'Sem município de nascimento', 'Sem sexo', 'não está em nenhuma rota'] as $esperado) {
            $this->assertStringContainsString($esperado, $msgs);
        }

        $this->completar();
        $m->update(['utiliza_transporte' => false]);
        $pendencias = app(Critica::class)->analisar(app(Coleta::class)->coletar($this->ano));
        $this->assertSame([], $pendencias->where('nivel', 'erro')->pluck('mensagem')->all());

        Pessoa::where('nome', 'Aluno')->first()->update(['possui_deficiencia' => true, 'deficiencias' => []]);
        $this->assertStringContainsString('sem informar o tipo', app(Critica::class)->analisar(app(Coleta::class)->coletar($this->ano))->pluck('mensagem')->implode("\n"));
    }

    private function leiauteDeTeste(): Leiaute
    {
        return Leiaute::deArray([
            'ano' => 2027,
            'por_escola' => [
                ['registro' => '00', 'fonte' => 'escola', 'campos' => [['fixo' => '00'], 'codigo_inep', ['valor' => 'ano_letivo_inicio', 'formato' => 'data']]],
                ['registro' => '20', 'fonte' => 'turmas', 'campos' => [['fixo' => '20'], 'escola.codigo_inep', 'id', 'nome', ['valor' => 'etapa', 'dominio' => 'etapa'],
                    ['valor' => 'dias_semana', 'expandir' => [1, 2, 3, 4, 5, 6, 7]]]],
                ['registro' => '30', 'fonte' => 'pessoas', 'campos' => [['fixo' => '30'], 'id', ['valor' => 'nome', 'formato' => 'maiusculo'],
                    ['valor' => 'raca_cor', 'dominio' => 'raca_cor'], ['valor' => 'deficiencias', 'expandir' => ['cegueira', 'tea']], ['valor' => 'profissional', 'formato' => 'booleano']]],
                ['registro' => '50', 'fonte' => 'docencias', 'campos' => [['fixo' => '50'], 'pessoa.id', 'turma.id']],
                ['registro' => '60', 'fonte' => 'matriculas', 'campos' => [['fixo' => '60'], 'pessoa.id', 'turma.id', ['valor' => 'transporte_publico', 'formato' => 'booleano']]],
            ],
            'final' => [['registro' => '99', 'campos' => [['fixo' => '99']]]],
            'dominios' => ['etapa' => ['ef_4' => 17], 'raca_cor' => ['nao_declarada' => 0, 'parda' => 3]],
        ]);
    }

    public function test_gerador_monta_o_arquivo_pelo_leiaute(): void
    {
        $this->matricular('João | da Silva', '2027-02-01');
        $this->completar();
        Pessoa::where('nome', 'like', 'João%')->first()->update(['possui_deficiencia' => true, 'deficiencias' => ['tea']]);

        $linhas = explode("\n", trim(app(Gerador::class)->gerar(app(Coleta::class)->coletar($this->ano), $this->leiauteDeTeste())));
        $turma = $this->turmaCenso->id;
        $aluno = Pessoa::where('nome', 'like', 'João%')->value('id');
        $prof = Pessoa::where('nome', 'Rita Moura')->value('id');

        $this->assertSame([
            '00|23000001|01/02/2027',
            "20|23000001|{$turma}|4º ano A|17|1|1|1|1|1|0|0",
            "30|{$prof}|RITA MOURA|3|0|0|1",                       // gestora e docente: uma linha só
            "30|{$aluno}|JOAO DA SILVA|0|0|1|0",                    // pipe do nome removido, sem acento
            "50|{$prof}|{$turma}",
            "60|{$aluno}|{$turma}|0",
            '99',
        ], $linhas);
    }

    public function test_valor_sem_codigo_no_leiaute_e_avisado(): void
    {
        $this->matricular('Aluna', '2027-02-01', ['raca_cor' => 'indigena']);
        $this->completar();
        Pessoa::where('nome', 'Aluna')->first()->update(['raca_cor' => 'indigena']);

        $this->expectExceptionMessage('Valor "indigena" sem código no domínio "raca_cor"');
        app(Gerador::class)->gerar(app(Coleta::class)->coletar($this->ano), $this->leiauteDeTeste());
    }

    public function test_tela_so_libera_o_arquivo_com_leiaute_e_sem_erros(): void
    {
        $this->matricular('Aluno', '2027-02-01');
        $pasta = sys_get_temp_dir().'/leiautes-'.uniqid();
        mkdir($pasta);
        config(['educacao.educacenso_leiautes' => $pasta]);

        try {
            Livewire::test(CensoEscolar::class)->assertSee('Não configurado')->assertActionDisabled('gerar');

            file_put_contents("{$pasta}/2027.php", '<?php return '.var_export($this->leiauteDeTeste()->definicao, true).';');
            Livewire::test(CensoEscolar::class)->assertSee('Configurado (2027)')->assertSee('Nenhum(a) diretor(a)')->assertActionDisabled('gerar');

            $this->completar();
            Livewire::test(CensoEscolar::class)->assertActionEnabled('gerar')->callAction('gerar')->assertFileDownloaded('educacenso-2027-matricula-inicial.txt');
        } finally {
            array_map('unlink', glob("{$pasta}/*") ?: []);
            rmdir($pasta);
        }

        $this->actingAs($this->usuario('professor'));
        $this->assertFalse(CensoEscolar::canAccess());
    }
}
