<?php

namespace Modules\AssistenciaSocial\Support;

/**
 * Benefícios eventuais da assistência social (LOAS, art. 22, e Decreto 6.307/2007).
 *
 * Os tipos, valores e limites são definidos pela lei municipal de cada órgão, por isso ficam em
 * cadastro (TipoBeneficio) e não aqui. Esta classe guarda só os domínios fixos e o fluxo.
 */
class Beneficios
{
    /** As quatro modalidades previstas na LOAS. */
    public const MODALIDADES = [
        'natalidade' => 'Natalidade',
        'funeral' => 'Funeral (morte)',
        'vulnerabilidade' => 'Vulnerabilidade temporária',
        'calamidade' => 'Calamidade pública',
    ];

    public const FORMAS = [
        'bem' => 'Bem de consumo (cesta básica, enxoval, urna...)',
        'servico' => 'Serviço (translado, exame, documento...)',
        'pecuniario' => 'Pecuniário (valor em dinheiro)',
    ];

    /** Fluxo: solicitado → com_parecer → deferido → entregue (ou indeferido / cancelado). */
    public const SITUACOES = [
        'solicitado' => 'Solicitado',
        'com_parecer' => 'Com parecer técnico',
        'deferido' => 'Deferido, a entregar',
        'entregue' => 'Entregue',
        'indeferido' => 'Indeferido',
        'cancelado' => 'Cancelado',
    ];

    public const CORES = [
        'solicitado' => 'info', 'com_parecer' => 'warning', 'deferido' => 'primary',
        'entregue' => 'success', 'indeferido' => 'danger', 'cancelado' => 'gray',
    ];

    /** Situações que contam para o limite por família (o benefício foi concedido). */
    public const CONCEDIDAS = ['deferido', 'entregue'];

    /** Situações em que ainda cabe parecer, edição ou indeferimento. */
    public const EM_ANALISE = ['solicitado', 'com_parecer'];

    public const PARECERES = [
        'favoravel' => 'Favorável à concessão',
        'desfavoravel' => 'Desfavorável à concessão',
    ];

    public static function moeda(?float $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }
}
