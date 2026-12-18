<?php

namespace Modules\AssistenciaSocial\Support;

use App\Models\Pessoa;
use App\Support\Modulos\Modulos;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Models\Violacao;

/**
 * Serviço de Convivência e Fortalecimento de Vínculos (Tipificação Nacional, Res. CNAS 109/2009;
 * reordenamento e público prioritário: Res. CNAS 1/2013).
 */
class Scfv
{
    /** Faixas etárias da Tipificação: chave => [rótulo, idade mínima, idade máxima]. */
    public const FAIXAS = [
        'ate_6' => ['Crianças até 6 anos', 0, 6],
        '6_15' => ['Crianças e adolescentes de 6 a 15 anos', 6, 15],
        '15_17' => ['Adolescentes de 15 a 17 anos', 15, 17],
        '18_29' => ['Jovens de 18 a 29 anos', 18, 29],
        '30_59' => ['Adultos de 30 a 59 anos', 30, 59],
        '60_mais' => ['Pessoas idosas (60 anos ou mais)', 60, null],
        'intergeracional' => ['Intergeracional (sem limite de idade)', null, null],
    ];

    /** Situações prioritárias para o SCFV (Res. CNAS 1/2013, art. 3º). */
    public const SITUACOES_PRIORITARIAS = [
        'isolamento' => 'Em situação de isolamento',
        'trabalho_infantil' => 'Trabalho infantil',
        'violencia_negligencia' => 'Vivência de violência e/ou negligência',
        'fora_escola' => 'Fora da escola ou com defasagem escolar superior a 2 anos',
        'acolhimento' => 'Em situação de acolhimento',
        'mse' => 'Em cumprimento de medida socioeducativa em meio aberto',
        'egresso_mse' => 'Egresso(a) de medidas socioeducativas',
        'abuso_exploracao_sexual' => 'Situação de abuso e/ou exploração sexual',
        'medida_protecao' => 'Com medidas de proteção do ECA',
        'rua' => 'Criança ou adolescente em situação de rua',
        'pcd' => 'Vulnerabilidade que diz respeito às pessoas com deficiência',
    ];

    /** Meta de atendimento do público prioritário sobre a capacidade (Res. CNAS 1/2013; base do cofinanciamento federal). */
    public const META_PRIORITARIO = 50;

    public const MOTIVOS_DESLIGAMENTO = [
        'faixa_etaria' => 'Mudança de faixa etária',
        'transferencia' => 'Transferência para outro grupo',
        'desistencia' => 'Desistência',
        'infrequencia' => 'Infrequência / não localizado(a)',
        'mudanca' => 'Mudança de endereço ou município',
        'obito' => 'Óbito',
        'outro' => 'Outro',
    ];

    public const DIAS_SEMANA = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];

    /** Faltas consecutivas que pedem contato com a família (busca ativa). */
    public const FALTAS_ALERTA = 3;

    public static function rotuloFaixa(?string $faixa): string
    {
        return self::FAIXAS[$faixa][0] ?? (string) $faixa;
    }

    /** @return array<string, string> */
    public static function opcoesFaixas(): array
    {
        return array_map(fn ($f) => $f[0], self::FAIXAS);
    }

    /** A idade cabe na faixa do grupo? (null = sem data de nascimento ou grupo intergeracional) */
    public static function idadeNaFaixa(?int $idade, string $faixa): ?bool
    {
        [, $min, $max] = self::FAIXAS[$faixa] ?? [null, null, null];
        if ($idade === null || ($min === null && $max === null)) {
            return null;
        }

        return $idade >= $min && ($max === null || $idade <= $max);
    }

    /** Quem pode ver quais situações prioritárias justificam a inscrição (dado sensível). */
    public static function veSituacoes(): bool
    {
        return auth()->user()?->canAny(['social.scfv.gerenciar', 'social.prontuario.visualizar']) ?? false;
    }

    /**
     * Situações prioritárias que o próprio sistema já registra para a pessoa, para sugerir na inscrição.
     * A técnica confirma; a comprovação continua sendo o documento técnico da unidade.
     *
     * @return array<string, string> situação => origem da sugestão
     */
    public static function situacoesSugeridas(Pessoa $pessoa): array
    {
        $sugestoes = [];
        $idade = $pessoa->idade();

        foreach (MedidaSocioeducativa::where('pessoa_id', $pessoa->id)->get(['situacao']) as $mse) {
            if (in_array($mse->situacao, ['aguardando', 'em_cumprimento'], true)) {
                $sugestoes['mse'] = 'medida socioeducativa em cumprimento no CREAS';
            } elseif (! isset($sugestoes['mse'])) {
                $sugestoes['egresso_mse'] = 'medida socioeducativa encerrada no CREAS';
            }
        }
        if (isset($sugestoes['mse'])) {
            unset($sugestoes['egresso_mse']);
        }

        $mapa = [
            'trabalho_infantil' => 'trabalho_infantil',
            'abuso_sexual' => 'abuso_exploracao_sexual', 'exploracao_sexual' => 'abuso_exploracao_sexual',
            'violencia_fisica' => 'violencia_negligencia', 'violencia_psicologica' => 'violencia_negligencia', 'negligencia_abandono' => 'violencia_negligencia',
        ];
        foreach (Violacao::where('pessoa_id', $pessoa->id)->where('situacao', 'ativa')->pluck('tipos')->flatten() as $tipo) {
            if (isset($mapa[$tipo])) {
                $sugestoes[$mapa[$tipo]] = 'violação de direitos registrada';
            } elseif ($tipo === 'situacao_rua' && $idade !== null && $idade < 18) {
                $sugestoes['rua'] = 'violação de direitos registrada';
            }
        }

        if ($idade !== null && $idade >= 6 && $idade <= 17 && self::semMatriculaNaRede($pessoa)) {
            $sugestoes['fora_escola'] = 'sem matrícula ativa na rede municipal (confirme se estuda na rede estadual ou privada)';
        }

        return $sugestoes;
    }

    private static function semMatriculaNaRede(Pessoa $pessoa): bool
    {
        $matricula = 'Modules\\Educacao\\Models\\Matricula';
        if (! Modulos::habilitado('educacao') || ! class_exists($matricula)) {
            return false;
        }

        return ! $matricula::whereHas('aluno', fn ($q) => $q->where('pessoa_id', $pessoa->id))->where('situacao', 'cursando')->exists();
    }
}
