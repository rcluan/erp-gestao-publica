<?php

namespace Modules\AssistenciaSocial\Support;

use App\Models\User;
use App\Support\Modulos\Modulos;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Territorio;
use Modules\Educacao\Models\AnoLetivo;
use Modules\Educacao\Models\Matricula;
use Modules\Educacao\Services\Rendimento;

/**
 * Integração Educação → CRAS: alunos beneficiários do Bolsa Família com frequência abaixo do mínimo
 * (risco de descumprimento de condicionalidade), para busca ativa e acompanhamento familiar.
 */
class AlertaFrequenciaEscolar
{
    public static function disponivel(): bool
    {
        return Modulos::habilitado('assistencia-social') && Modulos::habilitado('educacao.diario');
    }

    /**
     * IDs das matrículas em alerta visíveis ao usuário: famílias com prontuário nas unidades dele,
     * ou sem prontuário cujo bairro cai no território de uma unidade dele (ou em nenhum território).
     *
     * @return array<int>
     */
    public static function matriculas(User $user): array
    {
        if (! static::disponivel() || ! ($ano = AnoLetivo::corrente())) {
            return [];
        }

        $matriculas = Matricula::with('aluno.pessoa.familia.endereco')
            ->where('ano_letivo_id', $ano->id)->where('situacao', 'cursando')
            ->whereHas('aluno', fn ($q) => $q->where('beneficiario_bolsa_familia', true))
            ->whereIn('id', Rendimento::idsInfrequentes($ano))
            ->get();

        if (Suas::veTodaRede($user)) {
            return $matriculas->pluck('id')->all();
        }

        $minhas = Suas::unidadesDo($user);
        $prontuarios = Prontuario::whereIn('familia_id', $matriculas->pluck('aluno.pessoa.familia_id')->filter())->pluck('unidade_id', 'familia_id');

        return $matriculas->filter(function (Matricula $m) use ($minhas, $prontuarios) {
            $familia = $m->aluno->pessoa->familia;
            if ($familia && $prontuarios->has($familia->id)) {
                return in_array($prontuarios[$familia->id], $minhas);
            }
            $unidade = Territorio::unidadeDaLocalidade($familia?->endereco?->bairro);

            return $unidade === null || in_array($unidade, $minhas);
        })->pluck('id')->all();
    }
}
