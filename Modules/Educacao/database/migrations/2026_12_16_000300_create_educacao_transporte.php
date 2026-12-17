<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transporte escolar sobre a frota compartilhada (módulo Frota): veículos, condutores e a rota
 * genérica ficam em frota_*. Aqui só o que é da escola: ano letivo, dados do Educacenso,
 * escolas atendidas e alunos transportados.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Extensão 1:1 de frota_rotas para rotas de finalidade "escolar"
        Schema::create('edu_rotas', function (Blueprint $table) {
            $table->foreignId('rota_id')->primary()->constrained('frota_rotas')->cascadeOnDelete();
            $table->foreignId('ano_letivo_id')->constrained('edu_anos_letivos')->restrictOnDelete();
            $table->string('zona', 10)->default('rural');
            $table->string('poder_publico', 20)->default('municipal'); // responsável (Educacenso)
            $table->index('ano_letivo_id');
        });

        Schema::create('edu_rota_escola', function (Blueprint $table) {
            $table->foreignId('rota_id')->constrained('frota_rotas')->cascadeOnDelete();
            $table->foreignId('escola_id')->constrained('edu_escolas')->cascadeOnDelete();
            $table->primary(['rota_id', 'escola_id']);
        });

        Schema::create('edu_rota_alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rota_id')->constrained('frota_rotas')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('edu_matriculas')->cascadeOnDelete();
            $table->string('ponto_embarque', 150)->nullable();
            $table->timestamps();
            $table->unique(['rota_id', 'matricula_id']);
            $table->index('matricula_id');
        });
    }

    public function down(): void
    {
        foreach (['edu_rota_alunos', 'edu_rota_escola', 'edu_rotas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
