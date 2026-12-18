<?php

namespace Modules\AssistenciaSocial\Database\Seeders;

use App\Models\Familia;
use App\Models\Pessoa;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\AssistenciaSocial\Actions\VisitasDomiciliares;
use Modules\AssistenciaSocial\Models\Acompanhamento;
use Modules\AssistenciaSocial\Models\Atendimento;
use Modules\AssistenciaSocial\Models\AtividadeColetiva;
use Modules\AssistenciaSocial\Models\Encaminhamento;
use Modules\AssistenciaSocial\Models\MedidaSocioeducativa;
use Modules\AssistenciaSocial\Models\Prontuario;
use Modules\AssistenciaSocial\Models\Territorio;
use Modules\AssistenciaSocial\Models\Violacao;
use Modules\AssistenciaSocial\Models\Visita;

/**
 * Dados fictícios do SUAS no órgão demo. Roda depois do DemoOrgaoSeeder (unidades, técnica e família
 * Silva) e dos seeders de Educação/Frota (os filhos já estão matriculados; a frota já tem veículos).
 */
class AssistenciaSocialDemoSeeder extends Seeder
{
    public function run(): void
    {
        $semas = Unidade::where('sigla', 'SEMAS')->firstOrFail();
        $crasCentro = Unidade::where('nome', 'CRAS Centro')->firstOrFail();
        $creas = Unidade::where('tipo', 'creas')->firstOrFail();
        $crasVilaAlta = Unidade::create(['nome' => 'CRAS Vila Alta', 'tipo' => 'cras', 'parent_id' => $semas->id]);
        Unidade::create(['nome' => 'Centro POP', 'tipo' => 'centro_pop', 'parent_id' => $semas->id]);

        Territorio::create(['unidade_id' => $crasCentro->id, 'nome' => 'Território Centro', 'zona' => 'urbana', 'localidades' => ['Centro', 'Pimenta', 'São Miguel']]);
        Territorio::create(['unidade_id' => $crasVilaAlta->id, 'nome' => 'Território Vila Alta', 'zona' => 'urbana', 'localidades' => ['Vila Alta', 'Seminário', 'Muriti']]);
        Territorio::create(['unidade_id' => $crasVilaAlta->id, 'nome' => 'Zona rural norte', 'zona' => 'rural', 'localidades' => ['Sítio Lameiro', 'Distrito Belmonte']]);

        $tecnica = User::where('email', 'tecnica@demo.local')->firstOrFail();
        $usuarios = [];
        foreach ([
            ['Recepção CRAS Centro', 'recepcao@demo.local', 'recepcao_suas', $crasCentro, 'Agente administrativo'],
            ['Psicóloga do CREAS', 'creas@demo.local', 'tecnico_suas', $creas, 'Psicóloga'],
            ['Gestão da Assistência Social', 'social@demo.local', 'gestor_suas', $semas, 'Secretária de Assistência Social'],
        ] as [$nome, $email, $perfil, $unidade, $cargo]) {
            $u = User::create(['name' => $nome, 'email' => $email, 'password' => 'password', 'unidade_id' => $unidade->id, 'cargo' => $cargo]);
            $u->assignRole($perfil);
            $u->unidades()->attach($unidade);
            $usuarios[$perfil] = $u;
        }
        $psicologa = $usuarios['tecnico_suas'];

        // Família Silva (cadastro único demo): prontuário no CRAS Centro
        $silva = Familia::where('codigo_familiar', '00000000001')->firstOrFail();
        $francisca = $silva->responsavel;
        $joao = Pessoa::where('nome', 'João Pedro da Silva')->first();

        $acolhida = Atendimento::create([
            'unidade_id' => $crasCentro->id, 'pessoa_id' => $francisca->id, 'user_id' => $tecnica->id, 'data' => now()->subMonths(2)->setTime(9, 0),
            'tipo' => 'acolhida', 'forma' => 'presencial', 'servico' => 'paif', 'demandas' => ['inseguranca_alimentar', 'cadunico'],
            'descricao' => "Procurou a unidade relatando dificuldade para manter a alimentação dos filhos após perder o trabalho de diarista.\nOrientada sobre atualização cadastral e acompanhamento pelo PAIF.",
        ]);

        $prontuario = Prontuario::create([
            'familia_id' => $silva->id, 'unidade_id' => $crasCentro->id, 'tecnico_id' => $tecnica->id, 'aberto_em' => now()->subMonths(2)->toDateString(),
            'forma_ingresso' => 'demanda_espontanea', 'aberto_por' => $tecnica->id,
            'moradia' => ['tipo' => 'alugado', 'material' => 'alvenaria', 'comodos' => 3, 'esgoto' => 'fossa', 'agua_canalizada' => true, 'energia' => true, 'coleta_lixo' => true, 'acessivel' => false, 'area_risco' => false],
            'vulnerabilidades' => ['inseguranca_alimentar', 'descumprimento_condicionalidades', 'desemprego'],
        ]);
        foreach ($prontuario->membros()->with('pessoa')->get() as $membro) {
            $membro->update($membro->pessoa_id === $francisca->id
                ? ['escolaridade' => 'fundamental_completo', 'sabe_ler' => true, 'frequenta_escola' => false, 'trabalho' => 'desempregado', 'renda' => 0, 'beneficios' => ['bolsa_familia']]
                : ['escolaridade' => 'fundamental_incompleto', 'sabe_ler' => true, 'frequenta_escola' => true, 'trabalho' => 'nao_se_aplica', 'renda' => 0]);
        }

        // Plano de acompanhamento PAIF: os atendimentos de acompanhamento a partir daqui entram na evolução
        $paif = Acompanhamento::create([
            'prontuario_id' => $prontuario->id, 'unidade_id' => $crasCentro->id, 'servico' => 'paif', 'tecnico_id' => $tecnica->id, 'user_id' => $tecnica->id,
            'inicio' => now()->subMonth()->subDay()->toDateString(), 'reavaliar_em' => now()->addMonths(2)->toDateString(),
            'objetivos' => "Garantir a segurança alimentar da família.\nRegularizar a frequência escolar de João Pedro (condicionalidade do Bolsa Família).\nApoiar a inserção de Francisca no mercado de trabalho.",
        ]);
        foreach ([
            ['Atualizar o Cadastro Único', 'familia', -20, 'cumprida'],
            ['Acompanhar a frequência escolar de João Pedro junto à escola', 'equipe', 30, 'pendente'],
            ['Participar do grupo PAIF mensal', 'familia', 15, 'pendente'],
            ['Cadastro no SINE e curso de qualificação', 'rede', 10, 'pendente'],
        ] as [$descricao, $responsavel, $dias, $situacao]) {
            $paif->acoes()->create(['descricao' => $descricao, 'responsavel' => $responsavel, 'prazo' => now()->addDays($dias)->toDateString(), 'situacao' => $situacao]);
        }

        $particularizado = Atendimento::create([
            'unidade_id' => $crasCentro->id, 'pessoa_id' => $francisca->id, 'user_id' => $tecnica->id, 'data' => now()->subMonth()->setTime(14, 30),
            'tipo' => 'acompanhamento', 'forma' => 'presencial', 'servico' => 'paif', 'demandas' => ['bolsa_familia', 'trabalho_renda', 'saude'],
            'descricao' => "Família em descumprimento de condicionalidade (frequência escolar do filho mais velho).\nPactuado plano de acompanhamento; encaminhada ao SINE e à UBS para acompanhamento de hipertensão.",
        ]);
        Encaminhamento::create([
            'atendimento_id' => $particularizado->id, 'area' => 'saude', 'destino' => 'UBS Centro — equipe de Saúde da Família',
            'motivo' => 'Acompanhamento de hipertensão e avaliação do estado nutricional dos filhos.', 'prazo_retorno' => now()->subDays(5)->toDateString(),
            'situacao' => 'atendido', 'retorno_em' => now()->subDays(10)->toDateString(), 'retorno' => 'Consulta realizada; família inserida no acompanhamento da ESF.',
        ]);
        Encaminhamento::create([
            'atendimento_id' => $particularizado->id, 'area' => 'trabalho_renda', 'destino' => 'SINE / Casa do Trabalhador',
            'motivo' => 'Cadastro para intermediação de mão de obra e cursos de qualificação profissional.', 'prazo_retorno' => now()->subDays(3)->toDateString(),
        ]);

        // CREAS: violação de direitos notificada pelo Conselho Tutelar e acompanhamento PAEFI da mesma família
        $paefi = Acompanhamento::create([
            'prontuario_id' => $prontuario->id, 'unidade_id' => $creas->id, 'servico' => 'paefi', 'tecnico_id' => $psicologa->id, 'user_id' => $psicologa->id,
            'inicio' => now()->subWeeks(2)->toDateString(), 'reavaliar_em' => now()->subDays(2)->toDateString(),
            'objetivos' => 'Interromper a situação de violência psicológica e fortalecer a função protetiva da família.',
        ]);
        Violacao::create([
            'unidade_id' => $creas->id, 'pessoa_id' => $joao?->id ?? $francisca->id, 'tipos' => ['violencia_psicologica'], 'data_conhecimento' => now()->subWeeks(3)->toDateString(),
            'origem' => 'conselho_tutelar', 'vinculo_autor' => 'outro_familiar', 'acompanhamento_id' => $paefi->id, 'user_id' => $psicologa->id,
            'descricao' => 'Notificação do Conselho Tutelar nº 123/2026. Detalhes restritos à equipe do CREAS.',
        ]);

        // Atendimento no CREAS: a técnica do CRAS vê que existiu, mas não lê o relato
        Atendimento::create([
            'unidade_id' => $creas->id, 'pessoa_id' => $joao?->id ?? $francisca->id, 'user_id' => $psicologa->id, 'data' => now()->subWeeks(2)->setTime(10, 0),
            'tipo' => 'acompanhamento', 'forma' => 'presencial', 'servico' => 'paefi', 'demandas' => ['violacao_direitos'],
            'descricao' => 'Atendimento psicossocial após notificação do Conselho Tutelar. Conteúdo restrito à equipe do CREAS.',
        ]);

        // Visita realizada (vira atendimento) e visita agendada com veículo pedido à Frota
        $visitaFeita = Visita::create(['unidade_id' => $crasCentro->id, 'familia_id' => $silva->id, 'prevista_para' => now()->subWeeks(3)->setTime(9, 0), 'objetivo' => 'Conhecer as condições de moradia (PAIF)', 'user_id' => $tecnica->id]);
        $visitaFeita->tecnicos()->sync([$tecnica->id]);
        app(VisitasDomiciliares::class)->realizar($visitaFeita, [
            'servico' => 'paif', 'tipo' => 'acompanhamento', 'demandas' => ['moradia'],
            'descricao' => 'Casa alugada de três cômodos, limpa e organizada. Despensa com poucos alimentos.',
        ]);
        Atendimento::whereKey($visitaFeita->fresh()->atendimento_id)->update(['user_id' => $tecnica->id]);

        $agendada = app(VisitasDomiciliares::class)->agendar(
            ['unidade_id' => $crasCentro->id, 'familia_id' => $silva->id, 'prevista_para' => now()->addDays(3)->setTime(9, 0), 'objetivo' => 'Acompanhamento do plano familiar', 'user_id' => $tecnica->id],
            [$tecnica->id], solicitarVeiculo: VisitasDomiciliares::podeSolicitarVeiculo(),
        );

        // Família Oliveira (Vila Alta): só acolhida, ainda sem prontuário
        $oliveira = Familia::create(['renda_familiar_total' => 420, 'cadunico_atualizado_em' => now()->subYears(3)]);
        $oliveira->endereco()->create(['logradouro' => 'Rua das Flores', 'numero' => '55', 'bairro' => 'Vila Alta', 'zona' => 'urbana', 'cep' => '63100-100', 'municipio' => 'Crato', 'municipio_ibge' => '2304202', 'uf' => 'CE']);
        $antonia = Pessoa::create(['nome' => 'Antônia Oliveira Santos', 'cpf' => '361.048.725-90', 'nis' => '20987654321', 'data_nascimento' => '1979-11-02', 'sexo' => 'F', 'raca_cor' => 'preta', 'telefone' => '(88) 99876-5432']);
        $oliveira->definirResponsavel($antonia);
        Pessoa::create(['nome' => 'Raimundo Oliveira Santos', 'data_nascimento' => '1942-06-15', 'sexo' => 'M', 'raca_cor' => 'preta', 'familia_id' => $oliveira->id, 'parentesco' => 'pai_mae', 'possui_deficiencia' => true, 'deficiencias' => ['deficiencia_fisica']]);
        $kaua = Pessoa::create(['nome' => 'Kauã Oliveira Santos', 'data_nascimento' => now()->subYears(16)->subMonths(3)->toDateString(), 'sexo' => 'M', 'raca_cor' => 'preta', 'familia_id' => $oliveira->id, 'parentesco' => 'neto']);
        MedidaSocioeducativa::create([
            'unidade_id' => $creas->id, 'pessoa_id' => $kaua->id, 'tecnico_id' => $psicologa->id, 'user_id' => $psicologa->id, 'tipo' => 'la',
            'processo' => '0001234-56.2026.8.06.0071', 'orgao_determinante' => 'Vara da Infância e Juventude de Crato',
            'determinada_em' => now()->subMonths(2)->toDateString(), 'inicio' => now()->subWeeks(5)->toDateString(), 'prazo_meses' => 6,
        ]);
        MedidaSocioeducativa::create([
            'unidade_id' => $creas->id, 'pessoa_id' => $kaua->id, 'tecnico_id' => $psicologa->id, 'user_id' => $psicologa->id, 'tipo' => 'psc',
            'processo' => '0001234-56.2026.8.06.0071', 'orgao_determinante' => 'Vara da Infância e Juventude de Crato',
            'determinada_em' => now()->subWeek()->toDateString(), 'prazo_meses' => 4, 'horas_semanais' => 6, 'local_psc' => 'Biblioteca Pública Municipal',
        ]);
        Atendimento::create([
            'unidade_id' => $crasVilaAlta->id, 'pessoa_id' => $antonia->id, 'user_id' => $usuarios['recepcao_suas']->id, 'data' => now()->subDays(2)->setTime(8, 15),
            'tipo' => 'acolhida', 'forma' => 'presencial', 'servico' => 'cadunico', 'demandas' => ['bpc', 'cadunico'],
        ]);

        $grupo = AtividadeColetiva::create([
            'unidade_id' => $crasCentro->id, 'user_id' => $tecnica->id, 'data' => now()->subWeek()->setTime(15, 0), 'tipo' => 'grupo_familias',
            'servico' => 'paif', 'tema' => 'Direitos socioassistenciais e acesso a benefícios', 'participantes_sem_cadastro' => 8,
            'registro' => 'Roda de conversa com 9 famílias do território.',
        ]);
        $grupo->participantes()->sync([$francisca->id]);
    }
}
