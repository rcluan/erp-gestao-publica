<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Núcleo escolar (schema do órgão): escolas, calendário, estrutura curricular,
 * turmas, alunos (sobre o cadastro único de pessoas) e matrículas.
 * Prefixo edu_ evita colisão com tabelas de outros módulos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_escolas', function (Blueprint $table) {
            $table->id();
            // Toda escola é também uma unidade organizacional (lotação de servidores, escopo de acesso)
            $table->foreignId('unidade_id')->unique()->constrained('unidades')->restrictOnDelete();
            $table->string('nome');
            $table->string('codigo_inep', 8)->nullable()->unique();
            $table->string('zona', 10)->default('urbana'); // urbana, rural
            $table->string('telefone', 20)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('diretor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_anos_letivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('ano')->unique();
            $table->date('inicio');
            $table->date('fim');
            $table->string('tipo_periodo', 15)->default('bimestral'); // bimestral, trimestral, semestral
            $table->decimal('media_aprovacao', 4, 2)->default(6);
            $table->decimal('frequencia_minima', 5, 2)->default(75); // LDB art. 24, VI
            $table->unsignedSmallInteger('dias_letivos')->default(200);
            $table->string('situacao', 15)->default('aberto'); // planejamento, aberto, encerrado
            $table->timestamps();
        });

        Schema::create('edu_periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->string('nome', 40);
            $table->date('inicio');
            $table->date('fim');
            $table->unique(['ano_letivo_id', 'numero']);
        });

        Schema::create('edu_series', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 60);
            $table->string('etapa', 40); // creche, pre_escola, fundamental_iniciais, fundamental_finais, eja
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->unsignedTinyInteger('idade_referencia')->nullable();
            $table->boolean('avaliacao_conceitual')->default(false); // educação infantil: parecer, sem nota
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('edu_componentes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('sigla', 10)->nullable();
            $table->string('area', 40)->nullable(); // linguagens, matematica, ciencias_natureza, ciencias_humanas, ensino_religioso
            $table->timestamps();
        });

        Schema::create('edu_serie_componente', function (Blueprint $table) {
            $table->foreignId('serie_id')->constrained('edu_series')->cascadeOnDelete();
            $table->foreignId('componente_id')->constrained('edu_componentes')->cascadeOnDelete();
            $table->unsignedSmallInteger('carga_horaria_anual')->nullable();
            $table->primary(['serie_id', 'componente_id']);
        });

        Schema::create('edu_turmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('edu_escolas')->restrictOnDelete();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->restrictOnDelete();
            $table->foreignId('serie_id')->constrained('edu_series')->restrictOnDelete();
            $table->string('nome', 40); // ex.: "1º ano A"
            $table->string('turno', 15); // matutino, vespertino, noturno, integral
            $table->unsignedSmallInteger('vagas')->default(30);
            $table->string('sala', 30)->nullable();
            $table->string('codigo_inep', 12)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->unique(['escola_id', 'ano_letivo_id', 'nome']);
        });

        // Aluno = papel de uma pessoa do cadastro único (evita duplicar dados pessoais)
        Schema::create('edu_alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pessoa_id')->unique()->constrained('pessoas')->restrictOnDelete();
            $table->string('codigo_inep', 12)->nullable()->unique(); // ID do aluno no Educacenso
            $table->foreignId('responsavel_id')->nullable()->constrained('pessoas')->nullOnDelete();
            $table->string('responsavel_parentesco', 30)->nullable();
            $table->boolean('necessita_atendimento_especializado')->default(false);
            $table->string('tipo_deficiencia')->nullable();
            $table->boolean('beneficiario_bolsa_familia')->default(false);
            $table->text('restricoes_alimentares')->nullable(); // usado pela alimentação escolar
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_matriculas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique(); // ex.: 2027000123
            $table->foreignId('aluno_id')->constrained('edu_alunos')->restrictOnDelete();
            $table->foreignId('escola_id')->constrained('edu_escolas')->restrictOnDelete();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->restrictOnDelete();
            $table->foreignId('serie_id')->constrained('edu_series')->restrictOnDelete();
            $table->foreignId('turma_id')->nullable()->constrained('edu_turmas')->nullOnDelete();
            $table->date('data_matricula');
            $table->date('data_enturmacao')->nullable();
            $table->string('situacao', 20)->default('cursando');
            $table->date('data_saida')->nullable();
            $table->string('motivo_saida')->nullable();
            $table->boolean('utiliza_transporte')->default(false);
            $table->timestamps();

            $table->index(['ano_letivo_id', 'situacao']);
        });

        // Regra: no máximo uma matrícula "cursando" por aluno em cada ano letivo
        DB::statement("create unique index edu_matriculas_uma_ativa_por_ano on edu_matriculas (aluno_id, ano_letivo_id) where situacao = 'cursando'");
    }

    public function down(): void
    {
        foreach (['edu_matriculas', 'edu_alunos', 'edu_turmas', 'edu_serie_componente', 'edu_componentes', 'edu_series', 'edu_periodos', 'edu_anos_letivos', 'edu_escolas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
