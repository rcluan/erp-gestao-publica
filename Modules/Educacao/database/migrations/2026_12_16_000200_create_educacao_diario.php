<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Diário de classe: professores por turma, aulas, frequência e notas. */
return new class extends Migration
{
    public function up(): void
    {
        // componente_id nulo = professor regente/polivalente (todas as aulas da turma)
        Schema::create('edu_professor_turma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turma_id')->constrained('edu_turmas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('componente_id')->nullable()->constrained('edu_componentes')->cascadeOnDelete();
            $table->timestamps();
        });
        DB::statement('create unique index edu_professor_turma_unico on edu_professor_turma (turma_id, user_id, coalesce(componente_id, 0))');

        Schema::create('edu_aulas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turma_id')->constrained('edu_turmas')->cascadeOnDelete();
            $table->foreignId('componente_id')->nullable()->constrained('edu_componentes')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // quem registrou
            $table->date('data');
            $table->unsignedTinyInteger('quantidade')->default(1); // nº de aulas no dia
            $table->text('conteudo')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->index(['turma_id', 'data']);
        });
        DB::statement('create unique index edu_aulas_unica_por_dia on edu_aulas (turma_id, coalesce(componente_id, 0), data)');

        Schema::create('edu_frequencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aula_id')->constrained('edu_aulas')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('edu_matriculas')->cascadeOnDelete();
            $table->boolean('presente')->default(true);
            $table->boolean('justificada')->default(false);
            $table->unique(['aula_id', 'matricula_id']);
            $table->index('matricula_id');
        });

        Schema::create('edu_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('edu_matriculas')->cascadeOnDelete();
            $table->foreignId('componente_id')->nullable()->constrained('edu_componentes')->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained('edu_periodos')->cascadeOnDelete();
            $table->decimal('nota', 4, 2)->nullable();
            $table->text('parecer')->nullable(); // avaliação descritiva (Educação Infantil)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement('create unique index edu_notas_unica on edu_notas (matricula_id, coalesce(componente_id, 0), periodo_id)');
    }

    public function down(): void
    {
        foreach (['edu_notas', 'edu_frequencias', 'edu_aulas', 'edu_professor_turma'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
