<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SUAS — acompanhamento familiar (PAIF/PAEFI) com plano e evolução, violações de direitos
 * e medidas socioeducativas em meio aberto (LA/PSC).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soc_acompanhamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prontuario_id')->constrained('soc_prontuarios')->restrictOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->string('servico', 10); // paif | paefi
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('inicio');
            $table->text('objetivos'); // plano de acompanhamento: o que se pretende alcançar
            $table->date('reavaliar_em')->nullable();
            $table->string('situacao', 15)->default('em_andamento'); // em_andamento | desligado
            $table->date('desligado_em')->nullable();
            $table->string('motivo_desligamento', 30)->nullable(); // Suas::MOTIVOS_DESLIGAMENTO
            $table->text('parecer_desligamento')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unidade_id', 'situacao']);
        });
        // Um acompanhamento em andamento por família e serviço
        DB::statement("create unique index soc_acompanhamentos_ativo_unique on soc_acompanhamentos (prontuario_id, servico) where situacao = 'em_andamento'");

        // Ações pactuadas no plano (com a família, a equipe ou a rede)
        Schema::create('soc_plano_acoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acompanhamento_id')->constrained('soc_acompanhamentos')->cascadeOnDelete();
            $table->string('descricao', 300);
            $table->string('responsavel', 10)->default('familia'); // familia | equipe | rede
            $table->date('prazo')->nullable();
            $table->string('situacao', 15)->default('pendente'); // pendente | cumprida | nao_cumprida
            $table->string('observacao', 300)->nullable();
            $table->timestamps();
        });

        // Evolução = atendimentos de acompanhamento ligados ao plano
        Schema::table('soc_atendimentos', function (Blueprint $table) {
            $table->foreignId('acompanhamento_id')->nullable()->after('prontuario_id')->constrained('soc_acompanhamentos')->nullOnDelete();
        });

        Schema::create('soc_violacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete(); // vítima
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->jsonb('tipos'); // Suas::VIOLACOES
            $table->date('data_conhecimento');
            $table->string('origem', 30); // Suas::ORIGENS_VIOLACAO
            $table->string('vinculo_autor', 30)->nullable(); // Suas::VINCULOS_AUTOR
            $table->text('descricao')->nullable(); // cifrado — sigiloso
            $table->string('situacao', 15)->default('ativa'); // ativa | encerrada
            $table->date('encerrada_em')->nullable();
            $table->foreignId('acompanhamento_id')->nullable()->constrained('soc_acompanhamentos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unidade_id', 'data_conhecimento']);
        });

        Schema::create('soc_medidas_socioeducativas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete(); // adolescente
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->nullOnDelete(); // técnico(a) de referência
            $table->string('tipo', 5); // la | psc
            $table->string('processo', 40)->nullable(); // nº do processo
            $table->string('orgao_determinante', 150)->nullable(); // vara da infância
            $table->date('determinada_em');
            $table->date('inicio')->nullable();
            $table->unsignedSmallInteger('prazo_meses');
            $table->unsignedSmallInteger('horas_semanais')->nullable(); // PSC: até 8h semanais (ECA art. 117)
            $table->string('local_psc', 150)->nullable();
            $table->date('pia_em')->nullable(); // Plano Individual de Atendimento (Lei 12.594/2012)
            $table->string('situacao', 15)->default('aguardando'); // Suas::SITUACOES_MSE
            $table->date('encerrada_em')->nullable();
            $table->string('motivo_encerramento', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unidade_id', 'situacao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soc_medidas_socioeducativas');
        Schema::dropIfExists('soc_violacoes');
        Schema::table('soc_atendimentos', fn (Blueprint $table) => $table->dropConstrainedForeignId('acompanhamento_id'));
        Schema::dropIfExists('soc_plano_acoes');
        Schema::dropIfExists('soc_acompanhamentos');
    }
};
