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

    /**
     * Frequência escolar mínima exigida como condicionalidade do Bolsa Família
     * (Lei 14.601/2023, art. 10): 60% de 4 a 5 anos; 75% de 6 a 17 anos.
     * Fora dessas idades não há condicionalidade (null).
     */
    public static function frequenciaMinimaBolsaFamilia(?int $idade): ?float
    {
        return match (true) {
            $idade === null => null,
            $idade >= 4 && $idade < 6 => 60.0,
            $idade >= 6 && $idade < 18 => 75.0,
            default => null,
        };
    }

    /** Tipos de veículo (categorias do Educacenso). */
    public const TIPOS_VEICULO = [
        'onibus' => 'Ônibus', 'microonibus' => 'Micro-ônibus', 'van' => 'Van / Kombi',
        'bicicleta' => 'Bicicleta', 'tracao_animal' => 'Tração animal', 'outro_rodoviario' => 'Outro rodoviário',
        'embarcacao' => 'Embarcação', 'outro' => 'Outro',
    ];

    public const PROPRIEDADES_VEICULO = ['proprio' => 'Próprio (frota municipal)', 'terceirizado' => 'Terceirizado / contratado'];

    public const PODER_PUBLICO = ['municipal' => 'Municipal', 'estadual' => 'Estadual'];

    public const REFEICOES = [
        'desjejum' => 'Desjejum', 'lanche_manha' => 'Lanche da manhã', 'almoco' => 'Almoço',
        'lanche_tarde' => 'Lanche da tarde', 'jantar' => 'Jantar',
    ];

    public const DIAS_SEMANA = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta'];

    public const UNIDADES_GENERO = ['kg' => 'kg', 'l' => 'litro', 'un' => 'unidade', 'pct' => 'pacote', 'cx' => 'caixa', 'dz' => 'dúzia', 'lata' => 'lata'];

    public const CATEGORIAS_GENERO = [
        'hortifruti' => 'Hortifrúti', 'cereais' => 'Cereais e grãos', 'proteinas' => 'Carnes, ovos e proteínas',
        'laticinios' => 'Leite e derivados', 'panificacao' => 'Panificação', 'outros' => 'Outros',
    ];

    public const FONTES_RECURSO = ['pnae' => 'PNAE (FNDE)', 'proprio' => 'Recurso próprio', 'outro' => 'Outra fonte / doação'];

    public const TIPOS_MOVIMENTO = [
        'entrada' => 'Entrada (compra/recebimento)', 'consumo' => 'Consumo', 'perda' => 'Perda / vencimento',
        'transferencia' => 'Transferência', 'ajuste' => 'Ajuste de inventário',
    ];

    public const ZONAS = ['urbana' => 'Urbana', 'rural' => 'Rural'];
}
