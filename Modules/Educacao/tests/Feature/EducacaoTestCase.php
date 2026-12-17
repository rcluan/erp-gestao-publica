<?php

namespace Modules\Educacao\Tests\Feature;

use App\Actions\CriarOrgao;
use App\Models\Pessoa;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\ProfessorTurma;
use Modules\Educacao\Models\Profissional;
use Modules\Educacao\Models\Serie;
use Modules\Educacao\Models\Turma;
use Tests\Concerns\RecriaBanco;
use Tests\TestCase;

/** Base dos testes do módulo: órgão com licença de educação e tenancy inicializada. */
abstract class EducacaoTestCase extends TestCase
{
    use RecriaBanco;

    protected Tenant $tenant;

    protected User $admin;

    protected AnoLetivo $ano;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = app(CriarOrgao::class)(
            ['id' => 'edu', 'nome' => 'Prefeitura Edu'], 'edu.localhost', ['educacao'],
            ['name' => 'Admin', 'email' => 'admin@edu.gov.br', 'password' => 'segredo123'],
        );
        tenancy()->initialize($this->tenant);
        Filament::setCurrentPanel('app');

        $this->admin = User::first();
        $this->actingAs($this->admin);

        $this->ano = AnoLetivo::create(['ano' => 2027, 'inicio' => '2027-02-01', 'fim' => '2027-12-15']);
        $this->ano->gerarPeriodos();
    }

    /** Profissional escolar (opcionalmente ligado a um login). */
    protected function profissional(?User $user = null, string $nome = 'Profissional Teste', array $extra = []): Profissional
    {
        $pessoa = Pessoa::create(['nome' => $user?->name ?? $nome]);

        return Profissional::create(['pessoa_id' => $pessoa->id, 'user_id' => $user?->id, ...$extra]);
    }

    /** Atribui o usuário (via profissional) como docente da turma. */
    protected function atribuir(Turma $turma, User $user, ?int $componenteId = null): ProfessorTurma
    {
        $prof = Profissional::where('user_id', $user->id)->first() ?? $this->profissional($user);

        return $turma->professores()->create(['profissional_id' => $prof->id, 'componente_id' => $componenteId]);
    }

    protected function escola(string $nome = 'EMEF Centro'): Escola
    {
        return Escola::create(['nome' => $nome]);
    }

    protected function turma(Escola $escola, string $serie = '4º ano', int $vagas = 30, string $nome = 'A'): Turma
    {
        return Turma::create([
            'escola_id' => $escola->id, 'ano_letivo_id' => $this->ano->id, 'serie_id' => Serie::where('nome', $serie)->value('id'),
            'nome' => "{$serie} {$nome}", 'turno' => 'matutino', 'vagas' => $vagas,
        ]);
    }

    protected function aluno(string $nome = 'Aluno Teste', array $pessoa = []): Aluno
    {
        return Aluno::create(['pessoa_id' => Pessoa::create(['nome' => $nome, 'data_nascimento' => '2018-03-10'] + $pessoa)->id]);
    }

    protected function usuario(string $perfil, ?Escola $escola = null): User
    {
        $u = User::create(['name' => ucfirst($perfil), 'email' => "{$perfil}".uniqid().'@edu.gov.br', 'password' => 'segredo123', 'unidade_id' => $escola?->unidade_id]);
        $u->assignRole($perfil);
        if ($escola) {
            $u->unidades()->attach($escola->unidade_id);
        }

        return $u;
    }
}
