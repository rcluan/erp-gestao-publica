<?php

namespace Modules\Educacao\Tests\Feature;

use App\Models\DocumentoEmitido;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Educacao\Actions\Diario;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Filament\Pages\Relatorios;
use Modules\Educacao\Filament\Resources\Alunos\AlunoResource;
use Modules\Educacao\Filament\Widgets\AlunosInfrequentes;
use Modules\Educacao\Filament\Widgets\IndicadoresEducacao;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;
use Modules\Educacao\Services\Rendimento;
use Modules\Educacao\Support\Edu;

class DocumentosTest extends EducacaoTestCase
{
    private Escola $escola;

    private Turma $turmaA;

    private Matricula $mat;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-03 09:00');
        $this->escola = $this->escola();
        $this->turmaA = $this->turma($this->escola);
        $aluno = $this->aluno('Ana Clara de Souza', ['nis' => '12345678901', 'nome_mae' => 'Maria de Souza']);
        $aluno->update(['beneficiario_bolsa_familia' => true]);
        $this->mat = app(GestaoMatricula::class)->matricular(['aluno_id' => $aluno->id, 'escola_id' => $this->escola->id,
            'ano_letivo_id' => $this->ano->id, 'serie_id' => $this->turmaA->serie_id, 'turma_id' => $this->turmaA->id]);

        // 4 aulas em maio, 2 faltas → 50%
        Carbon::setTestNow('2027-05-20 09:00');
        foreach (['2027-05-04', '2027-05-05', '2027-05-06', '2027-05-07'] as $i => $dia) {
            app(Diario::class)->registrarAula($this->admin, $this->turmaA, null, $dia, [$this->mat->id => $i >= 2]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pdf(string $url, $user = null)
    {
        return $this->actingAs($user ?? $this->admin)->get("http://edu.localhost{$url}");
    }

    private function assertPdf($resposta): void
    {
        $resposta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }

    public function test_declaracao_registra_codigo_e_verificacao_publica(): void
    {
        $id = $this->mat->id;
        tenancy()->end();

        $this->assertPdf($this->pdf("/educacao/documentos/declaracao-matricula/{$id}"));

        tenancy()->initialize($this->tenant);
        $doc = DocumentoEmitido::sole();
        $this->assertSame('declaracao_matricula', $doc->tipo);
        $this->assertMatchesRegularExpression('/^[2-9A-Z]{4}-[2-9A-Z]{4}-[2-9A-Z]{4}$/', $doc->codigo);
        $this->assertSame(64, strlen($doc->hash));
        $this->assertSame('Ana C. de S.', $doc->resumo['Aluno(a)']);
        tenancy()->end();

        auth()->logout();
        $this->get('http://edu.localhost/verificar/'.strtolower(str_replace('-', '', $doc->codigo)))
            ->assertOk()->assertSee('Documento autêntico')->assertSee('Ana C. de S.')->assertDontSee('Ana Clara de Souza');
        $this->get('http://edu.localhost/verificar/AAAA-BBBB-CCCC')->assertNotFound()->assertSee('Código não encontrado');
    }

    public function test_todos_os_pdfs_sao_gerados(): void
    {
        [$m, $a, $t, $e] = [$this->mat->id, $this->mat->aluno_id, $this->turmaA->id, $this->escola->id];
        tenancy()->end();

        foreach ([
            "/educacao/documentos/boletim/{$m}", "/educacao/documentos/ficha-aluno/{$a}",
            "/educacao/documentos/lista-turma/{$t}", "/educacao/documentos/mapa-frequencia/{$t}?mes=2027-05",
            "/educacao/relatorios/quantitativo?escola={$e}", '/educacao/relatorios/bolsa-familia?mes=2027-05',
        ] as $url) {
            $this->assertPdf($this->pdf($url));
        }
        $this->pdf("/educacao/documentos/mapa-frequencia/{$t}?mes=2027-13")->assertStatus(422);
    }

    public function test_permissoes_e_escopo_dos_documentos(): void
    {
        $prof = $this->usuario('professor', $this->escola);
        $this->turmaA->professores()->create(['user_id' => $prof->id]);
        $outraTurma = $this->turma($this->escola, nome: 'B');
        $outraEscola = $this->escola('EMEF Outra');
        $secretariaOutra = $this->usuario('secretaria_escolar', $outraEscola);
        [$m, $t, $t2] = [$this->mat->id, $this->turmaA->id, $outraTurma->id];
        tenancy()->end();

        $this->pdf("/educacao/documentos/declaracao-matricula/{$m}", $prof)->assertForbidden();
        $this->assertPdf($this->pdf("/educacao/documentos/mapa-frequencia/{$t}", $prof));
        $this->pdf("/educacao/documentos/mapa-frequencia/{$t2}", $prof)->assertForbidden();
        $this->pdf('/educacao/relatorios/quantitativo', $prof)->assertForbidden();
        $this->pdf("/educacao/documentos/boletim/{$m}", $secretariaOutra)->assertNotFound();

        auth()->logout();
        $this->get("http://edu.localhost/educacao/documentos/boletim/{$m}")->assertRedirect();
    }

    public function test_condicionalidade_bolsa_familia_por_idade(): void
    {
        $this->assertNull(Edu::frequenciaMinimaBolsaFamilia(3));
        $this->assertSame(60.0, Edu::frequenciaMinimaBolsaFamilia(5));
        $this->assertSame(75.0, Edu::frequenciaMinimaBolsaFamilia(6));
        $this->assertSame(75.0, Edu::frequenciaMinimaBolsaFamilia(17));
        $this->assertNull(Edu::frequenciaMinimaBolsaFamilia(18));
    }

    public function test_infrequentes_e_frequencia_por_periodo(): void
    {
        $this->assertSame([$this->mat->id], Matricula::whereIn('id', Rendimento::idsInfrequentes($this->ano))->pluck('id')->all());
        $this->assertSame(50.0, Rendimento::frequencias([$this->mat->id], '2027-05-01', '2027-05-31')[$this->mat->id]['percentual']);
        $this->assertSame(100.0, Rendimento::frequencias([$this->mat->id], '2027-05-06', '2027-05-31')[$this->mat->id]['percentual']);
    }

    public function test_painel_e_busca_global(): void
    {
        Livewire::test(IndicadoresEducacao::class)->assertOk()->assertSee('Abaixo da frequência mínima');
        Livewire::test(AlunosInfrequentes::class)->assertOk()->assertSee('Ana Clara de Souza');

        $porMatricula = AlunoResource::getGlobalSearchResults((string) $this->mat->codigo);
        $this->assertSame(['Ana Clara de Souza'], $porMatricula->pluck('title')->all());
        $this->assertCount(1, AlunoResource::getGlobalSearchResults('123.456.789-01')->merge(AlunoResource::getGlobalSearchResults('12345678901'))->unique('title'));
    }

    public function test_tela_de_relatorios_monta_url(): void
    {
        Filament::setCurrentPanel('app');
        $tela = Livewire::test(Relatorios::class)
            ->set('data.tipo', 'mapa-frequencia')->set('data.turma', $this->turmaA->id)->set('data.mes', '2027-05')
            ->call('gerar')->assertHasNoErrors();

        $this->assertStringContainsString("/educacao/documentos/mapa-frequencia/{$this->turmaA->id}?mes=2027-05",
            $tela->instance()->urlDoRelatorio(['tipo' => 'mapa-frequencia', 'turma' => $this->turmaA->id, 'mes' => '2027-05']));
    }
}
