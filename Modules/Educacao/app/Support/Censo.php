<?php

namespace Modules\Educacao\Support;

/**
 * Domínios semânticos do Censo Escolar. Os códigos numéricos do INEP mudam de um ano para
 * outro e ficam no leiaute do ano (resources/educacenso/leiautes/<ano>.php, seção "dominios").
 */
class Censo
{
    public const ETAPAS = [
        'creche' => 'Educação infantil — creche', 'pre_escola' => 'Educação infantil — pré-escola',
        'infantil_unificada' => 'Educação infantil — unificada (creche e pré-escola)',
        'ef_1' => 'Ensino fundamental — 1º ano', 'ef_2' => 'Ensino fundamental — 2º ano', 'ef_3' => 'Ensino fundamental — 3º ano',
        'ef_4' => 'Ensino fundamental — 4º ano', 'ef_5' => 'Ensino fundamental — 5º ano', 'ef_6' => 'Ensino fundamental — 6º ano',
        'ef_7' => 'Ensino fundamental — 7º ano', 'ef_8' => 'Ensino fundamental — 8º ano', 'ef_9' => 'Ensino fundamental — 9º ano',
        'ef_multi' => 'Ensino fundamental — multietapa', 'ef_correcao_fluxo' => 'Ensino fundamental — correção de fluxo',
        'eja_ef_iniciais' => 'EJA — anos iniciais do fundamental', 'eja_ef_finais' => 'EJA — anos finais do fundamental',
        'eja_ef_misto' => 'EJA — fundamental (anos iniciais e finais)', 'eja_medio' => 'EJA — ensino médio',
        'em_1' => 'Ensino médio — 1ª série', 'em_2' => 'Ensino médio — 2ª série', 'em_3' => 'Ensino médio — 3ª série',
    ];

    public const DISCIPLINAS = [
        'lingua_portuguesa' => 'Língua Portuguesa', 'matematica' => 'Matemática', 'ciencias' => 'Ciências', 'historia' => 'História',
        'geografia' => 'Geografia', 'arte' => 'Arte', 'educacao_fisica' => 'Educação Física', 'ensino_religioso' => 'Ensino Religioso',
        'lingua_inglesa' => 'Língua Inglesa', 'lingua_espanhola' => 'Língua Espanhola', 'outra_lingua_estrangeira' => 'Outra língua estrangeira',
        'lingua_indigena' => 'Língua indígena', 'libras' => 'Libras', 'quimica' => 'Química', 'fisica' => 'Física', 'biologia' => 'Biologia',
        'filosofia' => 'Filosofia', 'sociologia' => 'Sociologia', 'estudos_sociais' => 'Estudos sociais', 'informatica' => 'Informática / computação',
        'outras' => 'Outras áreas do conhecimento',
    ];

    /** Categorias de veículo do transporte escolar público (derivadas do tipo e da capacidade na frota). */
    public const VEICULOS_TRANSPORTE = [
        'rodoviario_bicicleta' => 'Bicicleta', 'rodoviario_microonibus' => 'Micro-ônibus', 'rodoviario_onibus' => 'Ônibus',
        'rodoviario_tracao_animal' => 'Tração animal', 'rodoviario_van' => 'Van / Kombi', 'rodoviario_outro' => 'Outro rodoviário',
        'aquaviario_ate_5' => 'Embarcação até 5 alunos', 'aquaviario_5_a_15' => 'Embarcação de 5 a 15 alunos',
        'aquaviario_15_a_35' => 'Embarcação de 15 a 35 alunos', 'aquaviario_acima_35' => 'Embarcação acima de 35 alunos',
    ];

    /** Tipo da frota (Modules\Frota\Support\Frota::TIPOS_VEICULO) + capacidade → categoria do Censo. */
    public static function categoriaVeiculo(?string $tipo, ?int $capacidade): ?string
    {
        return match ($tipo) {
            null => null,
            'bicicleta' => 'rodoviario_bicicleta',
            'microonibus' => 'rodoviario_microonibus',
            'onibus' => 'rodoviario_onibus',
            'tracao_animal' => 'rodoviario_tracao_animal',
            'van' => 'rodoviario_van',
            'embarcacao' => match (true) {
                $capacidade <= 5 => 'aquaviario_ate_5',
                $capacidade <= 15 => 'aquaviario_5_a_15',
                $capacidade <= 35 => 'aquaviario_15_a_35',
                default => 'aquaviario_acima_35',
            },
            default => 'rodoviario_outro',
        };
    }

    public const DEPENDENCIAS = ['municipal' => 'Municipal', 'estadual' => 'Estadual', 'federal' => 'Federal', 'privada' => 'Privada'];

    public const SITUACOES_FUNCIONAMENTO = ['em_atividade' => 'Em atividade', 'paralisada' => 'Paralisada', 'extinta' => 'Extinta'];

    public const LOCALIZACOES_DIFERENCIADAS = [
        'nenhuma' => 'Não está em área de localização diferenciada', 'assentamento' => 'Área de assentamento',
        'terra_indigena' => 'Terra indígena', 'quilombola' => 'Área remanescente de quilombos',
        'comunidade_tradicional' => 'Área de povos e comunidades tradicionais',
    ];

    public const TIPOS_ATENDIMENTO = [
        'escolarizacao' => 'Escolarização', 'atividade_complementar' => 'Atividade complementar',
        'aee' => 'Atendimento educacional especializado (AEE)',
    ];

    public const MEDIACOES = ['presencial' => 'Presencial', 'semipresencial' => 'Semipresencial', 'ead' => 'Educação a distância'];

    public const ESCOLARIDADES = [
        'fundamental_incompleto' => 'Fundamental incompleto', 'fundamental_completo' => 'Fundamental completo',
        'medio_completo' => 'Ensino médio completo', 'superior' => 'Ensino superior',
    ];

    public const NIVEIS_FORMACAO = ['graduacao' => 'Graduação', 'especializacao' => 'Especialização', 'mestrado' => 'Mestrado', 'doutorado' => 'Doutorado'];

    public const FORMACOES_CONTINUADAS = [
        'creche' => 'Creche (0 a 3 anos)', 'pre_escola' => 'Pré-escola (4 e 5 anos)', 'anos_iniciais' => 'Anos iniciais do fundamental',
        'anos_finais' => 'Anos finais do fundamental', 'ensino_medio' => 'Ensino médio', 'eja' => 'Educação de jovens e adultos',
        'educacao_especial' => 'Educação especial', 'educacao_indigena' => 'Educação indígena', 'educacao_campo' => 'Educação do campo',
        'educacao_ambiental' => 'Educação ambiental', 'direitos_humanos' => 'Educação em direitos humanos',
        'genero_diversidade' => 'Gênero e diversidade sexual', 'direitos_crianca' => 'Direitos de crianças e adolescentes',
        'relacoes_etnico_raciais' => 'Relações étnico-raciais e história e cultura afro-brasileira e africana',
        'gestao_escolar' => 'Gestão escolar', 'outros' => 'Outros',
    ];

    public const FUNCOES_TURMA = [
        'docente' => 'Docente', 'auxiliar' => 'Auxiliar / assistente educacional',
        'monitor' => 'Profissional / monitor de atividade complementar', 'interprete_libras' => 'Tradutor(a) e intérprete de Libras',
        'docente_tutor' => 'Docente tutor (EaD)', 'guia_interprete' => 'Guia-intérprete',
        'apoio_deficiencia' => 'Profissional de apoio escolar para alunos com deficiência',
    ];

    public const SITUACOES_FUNCIONAIS = [
        'concursado' => 'Concursado / efetivo / estável', 'temporario' => 'Contrato temporário',
        'terceirizado' => 'Contrato terceirizado', 'clt' => 'Contrato CLT',
    ];

    public const CARGOS_GESTOR = ['diretor' => 'Diretor(a)', 'outro' => 'Outro cargo de gestão'];

    public const CRITERIOS_ACESSO_GESTOR = [
        'indicacao' => 'Exclusivamente por indicação / escolha da gestão',
        'processo_seletivo' => 'Processo seletivo qualificado',
        'eleicao' => 'Processo eleitoral com participação da comunidade escolar',
        'seletivo_e_eleicao' => 'Processo seletivo qualificado e eleição',
        'concurso' => 'Concurso público específico para gestor escolar',
        'outro' => 'Outro',
    ];
}
