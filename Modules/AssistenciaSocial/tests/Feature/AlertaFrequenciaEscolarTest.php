<?php

namespace Modules\AssistenciaSocial\Tests\Feature;

use App\Models\Pessoa;
use App\Models\Unidade;
use Livewire\Livewire;
use Modules\AssistenciaSocial\Filament\Widgets\FrequenciaEscolarBolsaFamilia;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Territorio;
use Modules\AssistenciaSocial\Support\AlertaFrequenciaEscolar;
use Modules\Educacao\Actions\GestaoMatricula;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Aula;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Frequencia;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;

class AlertaFrequenciaEscolarTest extends SocialTestCase
{
    protected function licencas(): array
    {
        return ['assistencia-social', 'educacao'];
    }

    public function test_alunos_do_bolsa_familia_infrequentes_chegam_ao_cras_do_territorio(): void
    {
        $outroCras = Unidade::create(['nome' => 'CRAS Norte', 'tipo' => 'cras']);
        Territorio::create(['unidade_id' => $this->cras->id, 'nome' => 'Centro', 'localidades' => ['Centro']]);
        Territorio::create(['unidade_id' => $outroCras->id, 'nome' => 'Norte', 'localidades' => ['Norte']]);

        $ano = AnoLetivo::create(['ano' => (int) date('Y'), 'inicio' => now()->startOfYear(), 'fim' => now()->endOfYear()]);
        $escola = Escola::create(['nome' => 'EMEF']);
        $turma = Turma::create(['escola_id' => $escola->id, 'ano_letivo_id' => $ano->id, 'serie_id' => Serie::firstOrCreate(['nome' => '5º ano'])->id, 'nome' => '5A', 'turno' => 'matutino', 'vagas' => 30]);

        $matricular = function (string $bairro, bool $bolsa) use ($ano, $escola, $turma) {
            $familia = $this->familia("Resp {$bairro} ".($bolsa ? 'BF' : 'X'), $bairro);
            $filho = Pessoa::where('familia_id', $familia->id)->where('parentesco', 'filho')->first();
            $aluno = Aluno::create(['pessoa_id' => $filho->id, 'beneficiario_bolsa_familia' => $bolsa]);

            return app(GestaoMatricula::class)->matricular(['aluno_id' => $aluno->id, 'escola_id' => $escola->id, 'ano_letivo_id' => $ano->id, 'serie_id' => $turma->serie_id, 'turma_id' => $turma->id]);
        };
        $centro = $matricular('Centro', true);
        $norte = $matricular('Norte', true);
        $semBolsa = $matricular('Centro', false);

        // Uma aula com os três ausentes: frequência 0%
        $aula = Aula::create(['turma_id' => $turma->id, 'data' => today(), 'quantidade' => 1]);
        foreach ([$centro, $norte, $semBolsa] as $m) {
            Frequencia::create(['aula_id' => $aula->id, 'matricula_id' => $m->id, 'presente' => false]);
        }

        $tecCras = $this->usuario('tecnico_suas', $this->cras);
        $gestor = $this->usuario('gestor_suas', $this->cras, 'Gestão');

        $this->assertSame([$centro->id], AlertaFrequenciaEscolar::matriculas($tecCras));
        $this->assertEqualsCanonicalizing([$centro->id, $norte->id], AlertaFrequenciaEscolar::matriculas($gestor));

        // Com prontuário, vale a unidade de referência (não o território)
        Prontuario::create(['familia_id' => $norte->aluno->pessoa->familia_id, 'unidade_id' => $this->cras->id, 'forma_ingresso' => 'busca_ativa']);
        $this->assertEqualsCanonicalizing([$centro->id, $norte->id], AlertaFrequenciaEscolar::matriculas($tecCras));

        $this->actingAs($tecCras);
        Livewire::test(FrequenciaEscolarBolsaFamilia::class)
            ->assertSee('Filho de Resp Centro BF')->assertSee('Filho de Resp Norte BF')->assertDontSee('Filho de Resp Centro X')
            ->assertSee('Sem prontuário')->assertSee('0,0%');
    }
}
