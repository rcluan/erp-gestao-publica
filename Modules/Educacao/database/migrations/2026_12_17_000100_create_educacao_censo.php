<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Censo Escolar (Educacenso): dados que a rede precisa declarar e ainda não tinha,
 * profissionais escolares (papel de uma pessoa do cadastro único) e gestores das escolas.
 * Valores são semânticos (Modules\Educacao\Support\Censo); os códigos do INEP ficam no leiaute do ano.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_escolas', function (Blueprint $table) {
            $table->string('dependencia_administrativa', 15)->default('municipal');
            $table->string('situacao_funcionamento', 15)->default('em_atividade');
            $table->string('localizacao_diferenciada', 30)->default('nenhuma');
        });

        Schema::table('edu_anos_letivos', function (Blueprint $table) {
            $table->date('censo_data_referencia')->nullable(); // padrão: última quarta-feira de maio
        });

        Schema::table('edu_series', function (Blueprint $table) {
            $table->string('etapa_censo', 30)->nullable();
        });

        Schema::table('edu_componentes', function (Blueprint $table) {
            $table->string('disciplina_censo', 40)->nullable(); // Censo::DISCIPLINAS
        });

        Schema::table('edu_turmas', function (Blueprint $table) {
            $table->string('tipo_atendimento', 30)->default('escolarizacao');
            $table->string('mediacao', 15)->default('presencial');
            $table->string('horario_inicio', 5)->nullable(); // HH:MM
            $table->string('horario_fim', 5)->nullable();
            $table->jsonb('dias_semana')->nullable(); // [1..7], 1 = segunda
            $table->string('etapa_censo', 30)->nullable(); // sobrepõe a da série (ex.: turma multietapa)
        });

        Schema::table('edu_alunos', function (Blueprint $table) {
            $table->dropColumn('tipo_deficiencia'); // agora em pessoas.deficiencias (tipos padronizados)
        });

        Schema::create('edu_profissionais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pessoa_id')->unique()->constrained('pessoas')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete(); // acesso ao sistema
            $table->string('codigo_inep', 12)->nullable()->unique(); // ID do profissional no Educacenso
            $table->string('escolaridade', 30)->nullable(); // Censo::ESCOLARIDADES
            $table->jsonb('formacao_continuada')->nullable(); // Censo::FORMACOES_CONTINUADAS
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_profissional_formacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profissional_id')->constrained('edu_profissionais')->cascadeOnDelete();
            $table->string('nivel', 20); // graduacao, especializacao, mestrado, doutorado
            $table->string('curso', 150);
            $table->string('codigo_curso', 20)->nullable(); // tabela de cursos do INEP
            $table->boolean('licenciatura')->default(false);
            $table->string('instituicao', 150)->nullable();
            $table->string('codigo_ies', 12)->nullable(); // código da IES no INEP
            $table->unsignedSmallInteger('ano_conclusao')->nullable();
            $table->timestamps();
        });

        Schema::create('edu_escola_gestores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('edu_escolas')->cascadeOnDelete();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->restrictOnDelete();
            $table->foreignId('profissional_id')->constrained('edu_profissionais')->restrictOnDelete();
            $table->string('cargo', 15)->default('diretor'); // diretor, outro
            $table->string('criterio_acesso', 30)->nullable();
            $table->string('situacao_funcional', 20)->nullable();
            $table->timestamps();
            $table->unique(['escola_id', 'ano_letivo_id', 'profissional_id']);
        });

        // Atribuição na turma passa a ser do profissional (com ou sem login), com a função exercida
        DB::statement('drop index if exists edu_professor_turma_unico');
        Schema::table('edu_professor_turma', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->foreignId('profissional_id')->after('turma_id')->constrained('edu_profissionais')->cascadeOnDelete();
            $table->string('funcao', 30)->default('docente'); // Censo::FUNCOES_TURMA
            $table->string('situacao_funcional', 20)->nullable(); // Censo::SITUACOES_FUNCIONAIS
        });
        DB::statement('create unique index edu_professor_turma_unico on edu_professor_turma (turma_id, profissional_id, funcao, coalesce(componente_id, 0))');
    }

    public function down(): void
    {
        DB::statement('drop index if exists edu_professor_turma_unico');
        Schema::table('edu_professor_turma', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profissional_id');
            $table->dropColumn(['funcao', 'situacao_funcional']);
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
        });
        Schema::dropIfExists('edu_escola_gestores');
        Schema::dropIfExists('edu_profissional_formacoes');
        Schema::dropIfExists('edu_profissionais');
        Schema::table('edu_alunos', fn (Blueprint $table) => $table->string('tipo_deficiencia')->nullable());
        Schema::table('edu_turmas', fn (Blueprint $table) => $table->dropColumn(['tipo_atendimento', 'mediacao', 'horario_inicio', 'horario_fim', 'dias_semana', 'etapa_censo']));
        Schema::table('edu_componentes', fn (Blueprint $table) => $table->dropColumn('disciplina_censo'));
        Schema::table('edu_series', fn (Blueprint $table) => $table->dropColumn('etapa_censo'));
        Schema::table('edu_anos_letivos', fn (Blueprint $table) => $table->dropColumn('censo_data_referencia'));
        Schema::table('edu_escolas', fn (Blueprint $table) => $table->dropColumn(['dependencia_administrativa', 'situacao_funcionamento', 'localizacao_diferenciada']));
    }
};
