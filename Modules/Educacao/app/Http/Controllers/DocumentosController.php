<?php

namespace Modules\Educacao\Http\Controllers;

use App\Models\User;
use App\Support\Modulos\Modulos;
use Illuminate\Http\Request;
use Modules\Educacao\Documentos\DocumentosEscolares;
use Modules\Educacao\Filament\Support\Locais;
use Modules\Educacao\Models\Aluno;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Cardapio;
use Modules\Educacao\Models\Escola;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Models\Rota;
use Modules\Educacao\Models\Turma;

/** Emissão dos PDFs do módulo com checagem de licença, permissão e escopo de escola. */
class DocumentosController
{
    public function __construct(private DocumentosEscolares $docs) {}

    public function documento(Request $request, string $tipo, int $id)
    {
        abort_unless(Modulos::habilitado('educacao'), 403, 'Módulo não contratado.');
        $this->exigirFuncionalidade(match ($tipo) {
            'boletim', 'historico', 'mapa-frequencia' => 'diario',
            'lista-rota' => 'transporte',
            'cardapio' => 'alimentacao',
            default => 'nucleo',
        });
        $user = $request->user();

        return match ($tipo) {
            'declaracao-matricula' => $this->docs->declaracaoMatricula($this->matricula($user, $id, ['edu.matriculas.gerenciar'])),
            'boletim' => $this->docs->boletim($this->matricula($user, $id, ['edu.matriculas.gerenciar', 'edu.alunos.visualizar'])),
            'ficha-aluno' => $this->docs->fichaAluno($this->aluno($user, $id)),
            'lista-turma' => $this->docs->listaTurma($this->turma($user, $id)),
            'cardapio' => $this->docs->cardapio($this->cardapio($user, $id)),
            'historico' => $this->docs->historico($this->aluno($user, $id)),
            'lista-rota' => $this->docs->listaRota($this->rota($user, $id)),
            'mapa-frequencia' => $this->docs->mapaFrequencia($this->turma($user, $id), $this->mes($request), $request->integer('componente') ?: null),
            default => abort(404),
        };
    }

    public function relatorio(Request $request, string $tipo)
    {
        abort_unless(Modulos::habilitado('educacao'), 403, 'Módulo não contratado.');
        $user = $request->user();

        $permissoes = match ($tipo) {
            'bolsa-familia', 'quantitativo' => ['edu.relatorios.visualizar'],
            'transporte' => ['edu.transporte.gerenciar', 'edu.relatorios.visualizar'],
            'agricultura-familiar' => ['edu.alimentacao.gerenciar'],
            'estoque', 'refeicoes', 'restricoes-alimentares' => ['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar'],
            default => abort(404),
        };
        abort_unless($user->canAny($permissoes), 403);
        $this->exigirFuncionalidade(match ($tipo) {
            'bolsa-familia' => 'diario',
            'transporte' => 'transporte',
            'agricultura-familiar', 'estoque', 'refeicoes', 'restricoes-alimentares' => 'alimentacao',
            default => 'nucleo',
        });

        $escola = $request->integer('escola') ? Escola::visiveisPara($user)->findOrFail($request->integer('escola')) : null;

        return match ($tipo) {
            'bolsa-familia' => $this->docs->frequenciaBolsaFamilia($user, $escola, $this->mes($request)),
            'quantitativo' => $this->docs->quantitativo($user, $escola),
            'transporte' => $this->docs->transporte($user),
            'agricultura-familiar' => $this->docs->agriculturaFamiliar($this->ano($request)),
            'estoque' => $this->docs->estoque(Locais::validar($request->query('local', Locais::CENTRAL))),
            'refeicoes' => $this->docs->refeicoes($user, $escola, $this->mes($request)),
            'restricoes-alimentares' => $this->docs->restricoesAlimentares($user, $escola),
        };
    }

    private function exigirFuncionalidade(string $recurso): void
    {
        abort_unless(Modulos::habilitado("educacao.{$recurso}"), 403, 'Funcionalidade não contratada.');
    }

    private function ano(Request $request): AnoLetivo
    {
        return $request->integer('ano') ? AnoLetivo::findOrFail($request->integer('ano')) : (AnoLetivo::corrente() ?? abort(404, 'Nenhum ano letivo.'));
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

    private function cardapio(User $user, int $id): Cardapio
    {
        abort_unless($user->canAny(['edu.alimentacao.gerenciar', 'edu.alimentacao.registrar']), 403);

        return Cardapio::findOrFail($id);
    }

    private function rota(User $user, int $id): Rota
    {
        abort_unless($user->canAny(['edu.transporte.gerenciar', 'edu.relatorios.visualizar']), 403);

        return Rota::findOrFail($id);
    }

    private function mes(Request $request): string
    {
        $mes = (string) $request->query('mes', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) === 1, 422, 'Mês inválido (use AAAA-MM).');

        return $mes;
    }
}
