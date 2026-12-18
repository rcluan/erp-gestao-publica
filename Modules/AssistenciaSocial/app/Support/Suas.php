<?php

namespace Modules\AssistenciaSocial\Support;

use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Domínios do SUAS (Tipificação Nacional, Prontuário SUAS do MDS, RMA) e escopo de unidades. */
class Suas
{
    /** Tipos de unidade do núcleo que são unidades socioassistenciais. */
    public const TIPOS_UNIDADE = ['cras', 'creas', 'centro_pop'];

    /** Serviços tipificados (Res. CNAS 109/2009) e ofertas usuais da unidade. */
    public const SERVICOS = [
        'paif' => 'PAIF — Proteção e Atendimento Integral à Família',
        'scfv' => 'SCFV — Convivência e Fortalecimento de Vínculos',
        'psb_domicilio' => 'Proteção Social Básica no Domicílio (PcD e idosos)',
        'cadunico' => 'Cadastro Único / Bolsa Família',
        'beneficios_eventuais' => 'Benefícios eventuais',
        'paefi' => 'PAEFI — Atendimento Especializado a Famílias e Indivíduos',
        'mse' => 'Medida socioeducativa em meio aberto (LA/PSC)',
        'abordagem_social' => 'Serviço Especializado em Abordagem Social',
        'pse_pcd_idosos' => 'PSE para Pessoas com Deficiência, Idosas e suas Famílias',
        'pop_rua' => 'Serviço Especializado para Pessoas em Situação de Rua',
        'outro' => 'Outro',
    ];

    public const SERVICOS_POR_UNIDADE = [
        'cras' => ['paif', 'scfv', 'psb_domicilio', 'cadunico', 'beneficios_eventuais', 'outro'],
        'creas' => ['paefi', 'mse', 'abordagem_social', 'pse_pcd_idosos', 'beneficios_eventuais', 'outro'],
        'centro_pop' => ['pop_rua', 'abordagem_social', 'cadunico', 'beneficios_eventuais', 'outro'],
    ];

    public const TIPOS_ATENDIMENTO = [
        'acolhida' => 'Acolhida',
        'particularizado' => 'Atendimento particularizado',
        'acompanhamento' => 'Atendimento de acompanhamento familiar',
        'orientacao' => 'Orientação / informação',
    ];

    public const FORMAS_ATENDIMENTO = [
        'presencial' => 'Presencial na unidade',
        'visita_domiciliar' => 'Visita domiciliar',
        'busca_ativa' => 'Busca ativa',
        'remoto' => 'Telefone / remoto',
    ];

    /** Forma de acesso da família à unidade (Prontuário SUAS). */
    public const FORMAS_INGRESSO = [
        'demanda_espontanea' => 'Demanda espontânea',
        'busca_ativa' => 'Busca ativa',
        'encaminhamento_psb' => 'Encaminhamento da Proteção Social Básica',
        'encaminhamento_pse' => 'Encaminhamento da Proteção Social Especial',
        'encaminhamento_saude' => 'Encaminhamento da saúde',
        'encaminhamento_educacao' => 'Encaminhamento da educação',
        'encaminhamento_sgd' => 'Encaminhamento do Sistema de Garantia de Direitos (Conselho Tutelar, MP, Judiciário)',
        'encaminhamento_outras' => 'Encaminhamento de outras políticas',
        'outra' => 'Outra',
    ];

    public const DEMANDAS = [
        'documentacao' => 'Documentação civil',
        'cadunico' => 'Inclusão/atualização no CadÚnico',
        'bolsa_familia' => 'Bolsa Família (acesso ou descumprimento)',
        'bpc' => 'BPC',
        'beneficio_eventual' => 'Benefício eventual',
        'inseguranca_alimentar' => 'Insegurança alimentar',
        'violacao_direitos' => 'Violência / violação de direitos',
        'conflito_familiar' => 'Conflito familiar / fragilidade de vínculos',
        'trabalho_renda' => 'Trabalho e renda',
        'saude' => 'Saúde',
        'educacao' => 'Educação',
        'moradia' => 'Moradia',
        'uso_substancias' => 'Uso de álcool e outras drogas',
        'situacao_rua' => 'Situação de rua',
        'outra' => 'Outra',
    ];

    public const AREAS_ENCAMINHAMENTO = [
        'rede_socioassistencial' => 'Rede socioassistencial',
        'saude' => 'Saúde',
        'educacao' => 'Educação',
        'trabalho_renda' => 'Trabalho, emprego e renda',
        'documentacao' => 'Documentação civil',
        'previdencia' => 'INSS / Previdência / BPC',
        'conselho_tutelar' => 'Conselho Tutelar',
        'justica' => 'Sistema de Justiça (MP, Defensoria, Judiciário)',
        'habitacao' => 'Habitação',
        'outra' => 'Outra',
    ];

    public const SITUACOES_ENCAMINHAMENTO = [
        'aguardando' => 'Aguardando retorno',
        'atendido' => 'Atendido',
        'nao_atendido' => 'Não atendido',
        'sem_retorno' => 'Sem retorno',
    ];

    public const SITUACOES_VISITA = [
        'agendada' => 'Agendada',
        'realizada' => 'Realizada',
        'nao_realizada' => 'Não realizada',
        'cancelada' => 'Cancelada',
    ];

    public const TIPOS_ATIVIDADE = [
        'grupo_familias' => 'Grupo / oficina com famílias',
        'palestra' => 'Palestra / encontro',
        'campanha' => 'Campanha / ação comunitária',
        'outro' => 'Outro',
    ];

    /** Condições habitacionais (seção do Prontuário SUAS). */
    public const MORADIA = [
        'tipo' => ['proprio' => 'Próprio', 'alugado' => 'Alugado', 'cedido' => 'Cedido', 'ocupacao' => 'Ocupação', 'improvisado' => 'Improvisado'],
        'material' => ['alvenaria' => 'Alvenaria', 'madeira' => 'Madeira', 'taipa' => 'Taipa', 'aproveitado' => 'Material aproveitado', 'outro' => 'Outro'],
        'esgoto' => ['rede' => 'Rede coletora', 'fossa' => 'Fossa', 'ceu_aberto' => 'Céu aberto / vala', 'nenhum' => 'Não possui banheiro'],
    ];

    public const VULNERABILIDADES = [
        'extrema_pobreza' => 'Extrema pobreza',
        'inseguranca_alimentar' => 'Insegurança alimentar',
        'descumprimento_condicionalidades' => 'Descumprimento de condicionalidades do Bolsa Família',
        'desemprego' => 'Desemprego de todos os adultos',
        'trabalho_infantil' => 'Trabalho infantil',
        'violencia_domestica' => 'Violência doméstica',
        'abuso_exploracao_sexual' => 'Abuso ou exploração sexual',
        'negligencia_abandono' => 'Negligência ou abandono',
        'situacao_rua' => 'Situação de rua',
        'uso_substancias' => 'Uso abusivo de álcool e outras drogas',
        'medida_socioeducativa' => 'Adolescente em medida socioeducativa',
        'membro_recluso' => 'Membro em privação de liberdade',
        'dependente_cuidados' => 'Pessoa com deficiência ou idosa dependente de cuidados',
        'area_risco' => 'Moradia em área de risco',
    ];

    public const ESCOLARIDADES = [
        'nunca_frequentou' => 'Nunca frequentou',
        'creche_pre' => 'Creche / pré-escola',
        'fundamental_incompleto' => 'Fundamental incompleto',
        'fundamental_completo' => 'Fundamental completo',
        'medio_incompleto' => 'Médio incompleto',
        'medio_completo' => 'Médio completo',
        'superior_incompleto' => 'Superior incompleto',
        'superior_completo' => 'Superior completo',
    ];

    public const TRABALHO = [
        'formal' => 'Empregado(a) com carteira / servidor(a)',
        'informal' => 'Trabalho informal / bicos',
        'autonomo' => 'Autônomo(a) / conta própria',
        'desempregado' => 'Desempregado(a)',
        'aposentado' => 'Aposentado(a) / pensionista',
        'nao_trabalha' => 'Não trabalha (estudante, do lar...)',
        'nao_se_aplica' => 'Não se aplica (criança)',
    ];

    public const BENEFICIOS = [
        'bolsa_familia' => 'Bolsa Família',
        'bpc_idoso' => 'BPC — pessoa idosa',
        'bpc_deficiencia' => 'BPC — pessoa com deficiência',
        'aposentadoria_pensao' => 'Aposentadoria / pensão',
        'seguro_desemprego' => 'Seguro-desemprego',
        'beneficio_estadual' => 'Programa estadual de transferência de renda',
        'beneficio_municipal' => 'Programa municipal de transferência de renda',
    ];

    public const SERVICOS_ACOMPANHAMENTO = ['paif' => 'PAIF', 'paefi' => 'PAEFI'];

    public const MOTIVOS_DESLIGAMENTO = [
        'superacao' => 'Superação das vulnerabilidades / objetivos alcançados',
        'mudanca_municipio' => 'Mudança de município',
        'transferencia' => 'Transferência para outra unidade ou serviço',
        'recusa' => 'Recusa ou desistência da família',
        'nao_localizada' => 'Família não localizada',
        'obito' => 'Óbito',
        'outro' => 'Outro',
    ];

    public const RESPONSAVEIS_ACAO = ['familia' => 'Família', 'equipe' => 'Equipe técnica', 'rede' => 'Rede de serviços'];

    public const SITUACOES_ACAO = ['pendente' => 'Pendente', 'cumprida' => 'Cumprida', 'nao_cumprida' => 'Não cumprida'];

    /** Violações de direitos (categorias do RMA do CREAS). */
    public const VIOLACOES = [
        'violencia_fisica' => 'Violência física',
        'violencia_psicologica' => 'Violência psicológica',
        'abuso_sexual' => 'Abuso sexual',
        'exploracao_sexual' => 'Exploração sexual',
        'negligencia_abandono' => 'Negligência ou abandono',
        'trabalho_infantil' => 'Trabalho infantil',
        'violencia_patrimonial' => 'Violência patrimonial / financeira',
        'discriminacao' => 'Discriminação (orientação sexual, raça, etnia...)',
        'trafico_pessoas' => 'Tráfico de pessoas',
        'situacao_rua' => 'Situação de rua',
        'outra' => 'Outra',
    ];

    public const ORIGENS_VIOLACAO = [
        'conselho_tutelar' => 'Conselho Tutelar',
        'disque_100' => 'Disque 100 / Ouvidoria',
        'ministerio_publico' => 'Ministério Público',
        'judiciario' => 'Poder Judiciário',
        'delegacia' => 'Delegacia / segurança pública',
        'saude' => 'Saúde',
        'educacao' => 'Educação',
        'cras' => 'CRAS / rede socioassistencial',
        'demanda_espontanea' => 'Demanda espontânea',
        'outra' => 'Outra',
    ];

    public const VINCULOS_AUTOR = [
        'pai_mae' => 'Pai ou mãe', 'padrasto_madrasta' => 'Padrasto ou madrasta', 'conjuge' => 'Cônjuge / companheiro(a) ou ex',
        'outro_familiar' => 'Outro familiar', 'conhecido' => 'Conhecido(a) / vizinho(a)', 'cuidador' => 'Cuidador(a) / instituição',
        'desconhecido' => 'Desconhecido(a)', 'nao_informado' => 'Não informado',
    ];

    public const TIPOS_MSE = ['la' => 'Liberdade Assistida (LA)', 'psc' => 'Prestação de Serviços à Comunidade (PSC)'];

    public const SITUACOES_MSE = [
        'aguardando' => 'Aguardando início',
        'em_cumprimento' => 'Em cumprimento',
        'cumprida' => 'Cumprida',
        'descumprida' => 'Descumprida',
        'extinta' => 'Extinta / transferida',
    ];

    /** Público prioritário da violação, pela idade/sexo da vítima (recortes do RMA). */
    public static function publicoDaPessoa(Pessoa $p): array
    {
        $idade = $p->idade();

        return array_values(array_filter([
            $idade !== null && $idade < 18 ? 'Criança/adolescente' : null,
            $idade !== null && $idade >= 60 ? 'Pessoa idosa' : null,
            $p->sexo === 'F' && ($idade === null || $idade >= 18) ? 'Mulher' : null,
            $p->possui_deficiencia ? 'Pessoa com deficiência' : null,
        ]));
    }

    /** IDs das unidades do usuário (lotação + unidades vinculadas). */
    public static function unidadesDo(User $user): array
    {
        return $user->unidades()->pluck('unidades.id')->push($user->unidade_id)->filter()->unique()->values()->all();
    }

    public static function veTodaRede(?User $user): bool
    {
        return $user?->can('social.rede.todas') ?? false;
    }

    /** Unidades socioassistenciais que o usuário pode usar (selects de formulários). */
    public static function unidades(?User $user = null): Builder
    {
        $user ??= auth()->user();

        return Unidade::query()->whereIn('tipo', self::TIPOS_UNIDADE)->where('ativo', true)
            ->when(! self::veTodaRede($user), fn ($q) => $q->whereIn('id', $user ? self::unidadesDo($user) : []))
            ->orderBy('nome');
    }

    /** @return array<string, string> */
    public static function servicosDaUnidade(?Unidade $unidade): array
    {
        $chaves = self::SERVICOS_POR_UNIDADE[$unidade?->tipo] ?? array_keys(self::SERVICOS);

        return array_intersect_key(self::SERVICOS, array_flip($chaves));
    }

    /** Unidade padrão do usuário para novos registros (a lotação, se for socioassistencial). */
    public static function unidadePadrao(?User $user = null): ?int
    {
        $user ??= auth()->user();
        $ids = self::unidades($user)->pluck('id');

        return $ids->contains($user?->unidade_id) ? $user->unidade_id : $ids->first();
    }
}
