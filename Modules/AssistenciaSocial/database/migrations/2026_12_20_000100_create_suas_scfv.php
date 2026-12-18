<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** SUAS — Serviço de Convivência e Fortalecimento de Vínculos: grupos, inscrições, encontros e frequência. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soc_scfv_grupos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete(); // CRAS de referência
            $table->string('nome', 150);
            $table->string('faixa_etaria', 20); // Scfv::FAIXAS
            $table->string('executor', 150)->nullable(); // OSC parceira (execução indireta); vazio = execução direta
            $table->string('local', 150)->nullable();
            $table->foreignId('orientador_id')->nullable()->constrained('users')->nullOnDelete(); // orientador(a) social
            $table->foreignId('tecnico_id')->nullable()->constrained('users')->nullOnDelete(); // técnico(a) de referência
            $table->unsignedSmallInteger('capacidade');
            $table->jsonb('dias_semana')->nullable();
            $table->time('horario_inicio')->nullable();
            $table->time('horario_fim')->nullable();
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->index(['unidade_id', 'ativo']);
        });

        Schema::create('soc_scfv_inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_id')->constrained('soc_scfv_grupos')->restrictOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete();
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->date('inscrito_em');
            $table->string('forma_acesso', 30)->nullable(); // Suas::FORMAS_INGRESSO
            $table->jsonb('situacoes_prioritarias')->nullable(); // Scfv::SITUACOES_PRIORITARIAS
            $table->boolean('prioritario')->default(false);
            $table->string('comprovacao', 200)->nullable(); // documento técnico que comprova a situação prioritária
            $table->string('situacao', 15)->default('ativa'); // ativa | desligada
            $table->date('desligado_em')->nullable();
            $table->string('motivo_desligamento', 20)->nullable(); // Scfv::MOTIVOS_DESLIGAMENTO
            $table->string('observacao', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['grupo_id', 'situacao']);
        });
        // Uma participação ativa por pessoa (não contar a mesma pessoa duas vezes): para trocar de grupo, desliga-se e inscreve-se no outro
        DB::statement("create unique index soc_scfv_inscricoes_ativa_unique on soc_scfv_inscricoes (pessoa_id) where situacao = 'ativa'");

        Schema::create('soc_scfv_encontros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_id')->constrained('soc_scfv_grupos')->cascadeOnDelete();
            $table->date('data');
            $table->string('tema', 200);
            $table->text('registro')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['grupo_id', 'data']);
        });

        Schema::create('soc_scfv_presencas', function (Blueprint $table) {
            $table->foreignId('encontro_id')->constrained('soc_scfv_encontros')->cascadeOnDelete();
            $table->foreignId('inscricao_id')->constrained('soc_scfv_inscricoes')->cascadeOnDelete();
            $table->boolean('presente');
            $table->primary(['encontro_id', 'inscricao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soc_scfv_presencas');
        Schema::dropIfExists('soc_scfv_encontros');
        Schema::dropIfExists('soc_scfv_inscricoes');
        Schema::dropIfExists('soc_scfv_grupos');
    }
};
