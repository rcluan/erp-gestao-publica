<?php

namespace Modules\AssistenciaSocial\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\AssistenciaSocial\Models\Beneficio;
use Modules\AssistenciaSocial\Support\Beneficios;

/**
 * Andamento do benefício eventual: parecer técnico → concessão (ou indeferimento) → entrega.
 * Cada passo exige a sua permissão, a visibilidade da unidade e a situação certa do fluxo.
 */
class AndamentoBeneficio
{
    public function parecer(Beneficio $b, User $user, string $resultado, string $texto): Beneficio
    {
        $this->autorizar($b, $user, ['social.beneficios.parecer']);
        $this->exigirSituacao($b, Beneficios::EM_ANALISE, 'Só é possível emitir parecer antes da decisão.');
        if (! array_key_exists($resultado, Beneficios::PARECERES)) {
            throw ValidationException::withMessages(['parecer_resultado' => 'Informe se o parecer é favorável ou desfavorável.']);
        }
        if (blank(trim($texto))) {
            throw ValidationException::withMessages(['parecer' => 'Fundamente o parecer técnico.']);
        }

        $b->update([
            'situacao' => 'com_parecer', 'parecer_resultado' => $resultado, 'parecer' => trim($texto),
            'parecer_por' => $user->id, 'parecer_em' => now(),
        ]);

        return $b;
    }

    /** @param  array{valor_concedido?: mixed, item?: ?string, quantidade?: mixed}  $dados */
    public function deferir(Beneficio $b, User $user, array $dados): Beneficio
    {
        $this->autorizar($b, $user, ['social.beneficios.conceder']);

        return DB::transaction(function () use ($b, $user, $dados) {
            $b = Beneficio::whereKey($b->getKey())->lockForUpdate()->firstOrFail();
            if ($b->situacao !== 'com_parecer') {
                throw ValidationException::withMessages(['situacao' => 'O benefício precisa ter parecer técnico antes de ser deferido.']);
            }
            if ($b->parecer_resultado !== 'favoravel') {
                throw ValidationException::withMessages(['situacao' => 'O parecer técnico é desfavorável. Indefira o pedido ou peça novo parecer.']);
            }

            $tipo = $b->tipo;
            $valor = filled($dados['valor_concedido'] ?? null) ? (float) $dados['valor_concedido'] : null;
            $erros = [];
            if ($tipo->pecuniario() && ($valor === null || $valor <= 0)) {
                $erros['valor_concedido'] = 'Informe o valor concedido.';
            }
            if ($valor !== null && $tipo->valor_maximo !== null && $valor > (float) $tipo->valor_maximo) {
                $erros['valor_concedido'] = 'O valor máximo deste benefício é '.Beneficios::moeda((float) $tipo->valor_maximo).'.';
            }
            if (! $tipo->pecuniario() && blank($dados['item'] ?? $b->item)) {
                $erros['item'] = 'Informe o bem ou serviço concedido.';
            }
            if ($msg = $b->mensagemLimite()) {
                $erros['valor_concedido'] = $msg;
            }
            if ($erros) {
                throw ValidationException::withMessages($erros);
            }

            $b->update([
                'situacao' => 'deferido', 'valor_concedido' => $valor,
                'item' => $tipo->pecuniario() ? $b->item : ($dados['item'] ?? $b->item),
                'quantidade' => $tipo->pecuniario() ? $b->quantidade : max(1, (int) ($dados['quantidade'] ?? $b->quantidade)),
                'decidido_por' => $user->id, 'decidido_em' => today(),
            ]);

            return $b;
        });
    }

    public function indeferir(Beneficio $b, User $user, string $justificativa): Beneficio
    {
        $this->autorizar($b, $user, ['social.beneficios.conceder']);
        $this->exigirSituacao($b, Beneficios::EM_ANALISE, 'Só é possível indeferir antes da concessão.');
        $this->exigirJustificativa($justificativa);

        $b->update(['situacao' => 'indeferido', 'justificativa' => trim($justificativa), 'decidido_por' => $user->id, 'decidido_em' => today()]);

        return $b;
    }

    /** @param  array{entregue_em?: mixed, recebedor_nome?: ?string, recebedor_documento?: ?string, observacao_entrega?: ?string}  $dados */
    public function entregar(Beneficio $b, User $user, array $dados): Beneficio
    {
        $this->autorizar($b, $user, ['social.beneficios.entregar']);
        $this->exigirSituacao($b, ['deferido'], 'Só é possível registrar a entrega de um benefício deferido.');

        $data = Carbon::parse($dados['entregue_em'] ?? today());
        $erros = [];
        if ($data->isFuture()) {
            $erros['entregue_em'] = 'A data da entrega não pode ser futura.';
        } elseif ($b->decidido_em && $data->lt($b->decidido_em)) {
            $erros['entregue_em'] = 'A entrega não pode ser anterior à concessão ('.$b->decidido_em->format('d/m/Y').').';
        }
        if (blank(trim($dados['recebedor_nome'] ?? ''))) {
            $erros['recebedor_nome'] = 'Informe quem recebeu o benefício.';
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        $b->update([
            'situacao' => 'entregue', 'entregue_em' => $data, 'entregue_por' => $user->id,
            'recebedor_nome' => trim($dados['recebedor_nome']), 'recebedor_documento' => $dados['recebedor_documento'] ?? null,
            'observacao_entrega' => $dados['observacao_entrega'] ?? null,
        ]);

        return $b;
    }

    public function cancelar(Beneficio $b, User $user, string $justificativa): Beneficio
    {
        $this->autorizar($b, $user, ['social.beneficios.solicitar', 'social.beneficios.conceder']);
        $this->exigirSituacao($b, ['solicitado', 'com_parecer', 'deferido'], 'Este benefício não pode mais ser cancelado.');
        $this->exigirJustificativa($justificativa);

        $b->update(['situacao' => 'cancelado', 'justificativa' => trim($justificativa)]);

        return $b;
    }

    private function autorizar(Beneficio $b, User $user, array $permissoes): void
    {
        if (! $user->canAny($permissoes) || ! $b->visivelPara($user)) {
            throw new AuthorizationException('Você não tem permissão para esta etapa do benefício eventual.');
        }
    }

    private function exigirSituacao(Beneficio $b, array $permitidas, string $mensagem): void
    {
        if (! in_array($b->situacao, $permitidas, true)) {
            throw ValidationException::withMessages(['situacao' => $mensagem]);
        }
    }

    private function exigirJustificativa(string $texto): void
    {
        if (mb_strlen(trim($texto)) < 5) {
            throw ValidationException::withMessages(['justificativa' => 'Informe a justificativa.']);
        }
    }
}
