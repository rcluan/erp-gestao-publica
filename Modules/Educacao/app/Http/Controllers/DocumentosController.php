<?php

namespace Modules\Educacao\Http\Controllers;

use App\Models\User;
use App\Support\Modulos\Modulos;
use Illuminate\Http\Request;
use Modules\Educacao\Documentos\DocumentosEscolares;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Turma;

/** Emissão dos PDFs do módulo com checagem de licença, permissão e escopo de escola. */
class DocumentosController
{
    public function __construct(private DocumentosEscolares $docs) {}

    public function documento(Request $request, string $tipo, int $id)
    {
        abort_unless(Modulos::habilitado('educacao'), 403, 'Módulo não contratado.');
        $user = $request->user();

        return match ($tipo) {
            'declaracao-matricula' => $this->docs->declaracaoMatricula($this->matricula($user, $id, ['edu.matriculas.gerenciar'])),
            'boletim' => $this->docs->boletim($this->matricula($user, $id, ['edu.matriculas.gerenciar', 'edu.alunos.visualizar'])),
            'ficha-aluno' => $this->docs->fichaAluno($this->aluno($user, $id)),
            'lista-turma' => $this->docs->listaTurma($this->turma($user, $id)),
            'mapa-frequencia' => $this->docs->mapaFrequencia($this->turma($user, $id), $this->mes($request), $request->integer('componente') ?: null),
            default => abort(404),
        };
    }

    public function relatorio(Request $request, string $tipo)
    {
        abort_unless(Modulos::habilitado('educacao'), 403, 'Módulo não contratado.');
        $user = $request->user();
        abort_unless($user->can('edu.relatorios.visualizar'), 403);

        $escola = $request->integer('escola') ? Escola::visiveisPara($user)->findOrFail($request->integer('escola')) : null;

        return match ($tipo) {
            'bolsa-familia' => $this->docs->frequenciaBolsaFamilia($user, $escola, $this->mes($request)),
            'quantitativo' => $this->docs->quantitativo($user, $escola),
            default => abort(404),
        };
    }

    private function matricula(User $user, int $id, array $permissoes): Matricula
    {
        abort_unless($user->canAny($permissoes), 403);

        return Matricula::visiveisPara($user)->findOrFail($id);
    }

    private function aluno(User $user, int $id): Aluno
    {
        abort_unless($user->canAny(['edu.alunos.visualizar', 'edu.matriculas.gerenciar']), 403);
        $aluno = Aluno::findOrFail($id);

        // Sem visão da rede: só alunos sem matrícula ou com matrícula numa escola visível
        if (! $user->can('edu.rede.todas') && $aluno->matriculas()->exists()) {
            abort_unless($aluno->matriculas()->visiveisPara($user)->exists(), 403);
        }

        return $aluno;
    }

    private function turma(User $user, int $id): Turma
    {
        $permitida = ($user->can('edu.relatorios.visualizar') && Turma::visiveisPara($user)->whereKey($id)->exists())
            || Turma::doDiario($user)->whereKey($id)->exists();
        abort_unless($permitida, 403);

        return Turma::findOrFail($id);
    }

    private function mes(Request $request): string
    {
        $mes = (string) $request->query('mes', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) === 1, 422, 'Mês inválido (use AAAA-MM).');

        return $mes;
    }
}
