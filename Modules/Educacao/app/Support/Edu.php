<?php

namespace Modules\Educacao\Support;

/** Vocabulários controlados do módulo (valores alinhados ao Educacenso quando aplicável). */
final class Edu
{
    public const ETAPAS = [
        'creche' => 'Educação Infantil — Creche',
        'pre_escola' => 'Educação Infantil — Pré-escola',
        'fundamental_iniciais' => 'Ensino Fundamental — Anos iniciais',
        'fundamental_finais' => 'Ensino Fundamental — Anos finais',
        'eja' => 'Educação de Jovens e Adultos',
    ];

    public const TURNOS = [
        'matutino' => 'Matutino', 'vespertino' => 'Vespertino', 'noturno' => 'Noturno', 'integral' => 'Integral',
    ];

    public const TIPOS_PERIODO = ['bimestral' => 'Bimestral (4)', 'trimestral' => 'Trimestral (3)', 'semestral' => 'Semestral (2)'];

    public const QTD_PERIODOS = ['bimestral' => 4, 'trimestral' => 3, 'semestral' => 2];

    public const SITUACOES_ANO = ['planejamento' => 'Em planejamento', 'aberto' => 'Aberto', 'encerrado' => 'Encerrado'];

    public const SITUACOES_MATRICULA = [
        'cursando' => 'Cursando',
        'transferido' => 'Transferido',
        'abandono' => 'Deixou de frequentar',
        'aprovado' => 'Aprovado',
        'reprovado' => 'Reprovado',
        'remanejado' => 'Remanejado',
        'falecido' => 'Falecido',
        'cancelada' => 'Cancelada',
    ];

    /** Situações que encerram a matrícula (exigem data de saída). */
    public const SITUACOES_SAIDA = ['transferido', 'abandono', 'remanejado', 'falecido', 'cancelada'];

    public const AREAS = [
        'linguagens' => 'Linguagens', 'matematica' => 'Matemática', 'ciencias_natureza' => 'Ciências da Natureza',
        'ciencias_humanas' => 'Ciências Humanas', 'ensino_religioso' => 'Ensino Religioso',
    ];

    public const ZONAS = ['urbana' => 'Urbana', 'rural' => 'Rural'];
}
