<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SUAS — atendimento e Prontuário SUAS (modelo MDS).
 *
 * As unidades (CRAS, CREAS, Centro POP) são as do núcleo (tabela unidades, tipo = cras|creas|centro_pop).
 * Textos de atendimento/visita são cifrados na aplicação (cast "encrypted"): dado pessoal sensível (LGPD art. 11).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Território de abrangência da unidade (bairros/localidades), usado para sugerir o CRAS de referência
        Schema::create('soc_territorios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->string('nome', 120);
            $table->string('zona', 10)->nullable(); // urbana | rural
            $table->jsonb('localidades')->nullable(); // bairros, sítios, distritos
            $table->timestamps();
        });

        Schema::create('soc_prontuarios', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 12)->unique(); // 0001/2027
            $table->foreignId('familia_id')->unique()->constrained('familias')->restrictOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete(); // unidade de referência
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->nullOnDelete(); // técnico(a) de referência
            $table->date('aberto_em');
            $table->string('forma_ingresso', 40); // Suas::FORMAS_INGRESSO
            $table->string('situacao', 15)->default('ativo'); // ativo | arquivado
            $table->date('arquivado_em')->nullable();
            $table->string('motivo_arquivamento', 200)->nullable();
            $table->jsonb('moradia')->nullable(); // condições habitacionais (Suas::MORADIA)
            $table->jsonb('vulnerabilidades')->nullable(); // Suas::VULNERABILIDADES
            $table->text('observacoes')->nullable();
            $table->foreignId('aberto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unidade_id', 'situacao']);
        });

        // Situação de cada membro da família no prontuário (escolaridade, trabalho, renda, benefícios, saúde)
        Schema::create('soc_prontuario_membros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prontuario_id')->constrained('soc_prontuarios')->cascadeOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete();
            $table->boolean('sabe_ler')->nullable();
            $table->boolean('frequenta_escola')->nullable();
            $table->string('escolaridade', 30)->nullable(); // Suas::ESCOLARIDADES
            $table->string('trabalho', 30)->nullable(); // Suas::TRABALHO
            $table->string('ocupacao', 120)->nullable();
            $table->decimal('renda', 10, 2)->nullable();
            $table->jsonb('beneficios')->nullable(); // Suas::BENEFICIOS
            $table->boolean('gestante')->default(false);
            $table->boolean('doenca_grave')->default(false); // doença crônica/grave ou dependência de cuidados
            $table->boolean('ativo')->default(true); // false = saiu da composição familiar
            $table->timestamps();
            $table->unique(['prontuario_id', 'pessoa_id']);
        });

        Schema::create('soc_atendimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete();
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->foreignId('prontuario_id')->nullable()->constrained('soc_prontuarios')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // quem atendeu
            $table->dateTime('data');
            $table->string('tipo', 20); // Suas::TIPOS_ATENDIMENTO (acolhida, particularizado...)
            $table->string('forma', 20); // Suas::FORMAS_ATENDIMENTO
            $table->string('servico', 30); // Suas::SERVICOS
            $table->jsonb('demandas')->nullable(); // Suas::DEMANDAS
            $table->text('descricao')->nullable(); // cifrado — sigiloso
            $table->timestamps();
            $table->index(['unidade_id', 'data']);
            $table->index(['familia_id', 'data']);
        });

        // Atividades coletivas (grupos PAIF, oficinas com famílias, palestras, campanhas)
        Schema::create('soc_atividades_coletivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('data');
            $table->string('tipo', 30); // Suas::TIPOS_ATIVIDADE
            $table->string('servico', 30);
            $table->string('tema', 200);
            $table->unsignedInteger('participantes_sem_cadastro')->default(0);
            $table->text('registro')->nullable();
            $table->timestamps();
            $table->index(['unidade_id', 'data']);
        });

        Schema::create('soc_atividade_participantes', function (Blueprint $table) {
            $table->foreignId('atividade_id')->constrained('soc_atividades_coletivas')->cascadeOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete();
            $table->primary(['atividade_id', 'pessoa_id']);
        });

        Schema::create('soc_encaminhamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete(); // quem encaminhou
            $table->foreignId('atendimento_id')->nullable()->constrained('soc_atendimentos')->nullOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete();
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('data');
            $table->string('area', 30); // Suas::AREAS_ENCAMINHAMENTO
            $table->foreignId('unidade_destino_id')->nullable()->constrained('unidades')->nullOnDelete(); // unidade do próprio órgão
            $table->string('destino', 200); // nome do serviço/órgão de destino
            $table->text('motivo');
            $table->date('prazo_retorno')->nullable();
            $table->string('situacao', 20)->default('aguardando'); // Suas::SITUACOES_ENCAMINHAMENTO
            $table->date('retorno_em')->nullable();
            $table->text('retorno')->nullable();
            $table->timestamps();
            $table->index(['unidade_id', 'situacao']);
        });

        Schema::create('soc_visitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('familia_id')->constrained('familias')->restrictOnDelete();
            $table->foreignId('prontuario_id')->nullable()->constrained('soc_prontuarios')->nullOnDelete();
            $table->dateTime('prevista_para');
            $table->string('objetivo', 200);
            $table->string('situacao', 20)->default('agendada'); // Suas::SITUACOES_VISITA
            $table->foreignId('atendimento_id')->nullable()->constrained('soc_atendimentos')->nullOnDelete(); // registro da visita realizada
            $table->foreignId('viagem_id')->nullable()->constrained('frota_viagens')->nullOnDelete(); // veículo solicitado à frota
            $table->string('motivo_nao_realizacao', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // quem agendou
            $table->timestamps();
            $table->index(['unidade_id', 'prevista_para']);
        });

        Schema::create('soc_visita_tecnicos', function (Blueprint $table) {
            $table->foreignId('visita_id')->constrained('soc_visitas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['visita_id', 'user_id']);
        });

        // Trilha de acesso ao prontuário (leitura e impressão), além da auditoria de alterações
        Schema::create('soc_acessos_prontuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prontuario_id')->constrained('soc_prontuarios')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acao', 20); // visualizar | imprimir
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['prontuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['soc_acessos_prontuario', 'soc_visita_tecnicos', 'soc_visitas', 'soc_encaminhamentos', 'soc_atividade_participantes',
            'soc_atividades_coletivas', 'soc_atendimentos', 'soc_prontuario_membros', 'soc_prontuarios', 'soc_territorios'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
    }
};
