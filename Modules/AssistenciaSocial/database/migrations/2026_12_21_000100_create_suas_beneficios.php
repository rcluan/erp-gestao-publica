<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SUAS — benefícios eventuais: tipos conforme a lei municipal (valor máximo e limite por família)
 * e o fluxo solicitação → parecer técnico → concessão → entrega, com recibo em PDF.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soc_beneficio_tipos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120)->unique();
            $table->string('modalidade', 20); // Beneficios::MODALIDADES
            $table->string('forma', 12); // Beneficios::FORMAS
            $table->text('descricao')->nullable();
            $table->string('base_legal', 200)->nullable(); // lei/decreto municipal que o institui
            $table->decimal('valor_maximo', 10, 2)->nullable();
            $table->unsignedSmallInteger('limite_por_familia')->nullable(); // concessões por família no período
            $table->unsignedSmallInteger('periodo_meses')->default(12);
            $table->text('documentos_exigidos')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('soc_beneficios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_id')->constrained('soc_beneficio_tipos')->restrictOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('pessoa_id')->constrained('pessoas')->restrictOnDelete(); // requerente
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->date('solicitado_em');
            $table->text('motivo'); // cifrado — situação de vulnerabilidade
            $table->string('item', 150)->nullable(); // bem ou serviço (ex.: cesta básica)
            $table->unsignedSmallInteger('quantidade')->default(1);
            $table->decimal('valor_solicitado', 10, 2)->nullable();
            $table->string('situacao', 15)->default('solicitado'); // Beneficios::SITUACOES

            $table->string('parecer_resultado', 15)->nullable(); // favoravel | desfavoravel
            $table->text('parecer')->nullable(); // cifrado
            $table->foreignId('parecer_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('parecer_em')->nullable();

            $table->decimal('valor_concedido', 10, 2)->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->date('decidido_em')->nullable(); // deferimento ou indeferimento
            $table->string('justificativa', 300)->nullable(); // indeferimento ou cancelamento

            $table->date('entregue_em')->nullable();
            $table->foreignId('entregue_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recebedor_nome', 150)->nullable();
            $table->string('recebedor_documento', 30)->nullable();
            $table->string('observacao_entrega', 300)->nullable();

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['unidade_id', 'situacao']);
            $table->index(['tipo_id', 'familia_id', 'situacao']);
            $table->index(['tipo_id', 'pessoa_id', 'situacao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soc_beneficios');
        Schema::dropIfExists('soc_beneficio_tipos');
    }
};
