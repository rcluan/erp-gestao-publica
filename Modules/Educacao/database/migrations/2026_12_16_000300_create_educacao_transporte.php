<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Transporte escolar: veículos, condutores, rotas e alunos transportados. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_veiculos', function (Blueprint $table) {
            $table->id();
            $table->string('placa', 10)->unique();
            $table->string('descricao', 120); // marca/modelo
            $table->string('tipo', 30); // Edu::TIPOS_VEICULO (alinhado ao Educacenso)
            $table->unsignedSmallInteger('capacidade');
            $table->unsignedSmallInteger('ano_fabricacao')->nullable();
            $table->string('propriedade', 20)->default('proprio'); // proprio | terceirizado
            $table->string('empresa', 150)->nullable(); // contratada, quando terceirizado
            $table->boolean('acessivel')->default(false);
            $table->date('vistoria_validade')->nullable(); // CTB art. 136, II: inspeção semestral
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_motoristas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('cpf', 14)->nullable()->unique();
            $table->string('telefone', 20)->nullable();
            $table->string('cnh_numero', 20)->nullable();
            $table->string('cnh_categoria', 3)->nullable();
            $table->date('cnh_validade')->nullable();
            $table->date('curso_validade')->nullable(); // curso especializado (CTB art. 138, V)
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edu_rotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('nome', 150);
            $table->string('turno', 20);
            $table->string('zona', 10)->default('rural');
            $table->string('poder_publico', 20)->default('municipal'); // responsável (Educacenso)
            $table->foreignId('veiculo_id')->nullable()->constrained('edu_veiculos')->nullOnDelete();
            $table->foreignId('motorista_id')->nullable()->constrained('edu_motoristas')->nullOnDelete();
            $table->decimal('km_diario', 7, 1)->nullable(); // ida + volta
            $table->string('saida_prevista', 5)->nullable(); // HH:MM
            $table->text('itinerario')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->unique(['ano_letivo_id', 'codigo']);
        });

        Schema::create('edu_rota_escola', function (Blueprint $table) {
            $table->foreignId('rota_id')->constrained('edu_rotas')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('edu_escolas')->cascadeOnDelete();
            $table->primary(['rota_id', 'escola_id']);
        });

        Schema::create('edu_rota_alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rota_id')->constrained('edu_rotas')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('edu_matriculas')->cascadeOnDelete();
            $table->string('ponto_embarque', 150)->nullable();
            $table->timestamps();
            $table->unique(['rota_id', 'matricula_id']);
            $table->index('matricula_id');
        });
    }

    public function down(): void
    {
        foreach (['edu_rota_alunos', 'edu_rota_escola', 'edu_rotas', 'edu_motoristas', 'edu_veiculos'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
