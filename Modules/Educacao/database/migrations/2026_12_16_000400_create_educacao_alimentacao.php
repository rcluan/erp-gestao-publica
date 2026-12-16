<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Alimentação escolar (PNAE): gêneros, fornecedores, estoque, cardápios e refeições servidas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_anos_letivos', function (Blueprint $table) {
            $table->decimal('pnae_valor_repassado', 14, 2)->nullable(); // recursos do FNDE no exercício
            $table->decimal('pnae_meta_agricultura_familiar', 5, 2)->default(45); // Lei 11.947/2009, art. 14 (Lei 15.226/2025)
        });

        Schema::create('edu_generos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120)->unique();
            $table->string('unidade', 10); // kg, l, un, pct, cx, dz
            $table->string('categoria', 30)->nullable();
            $table->boolean('perecivel')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('edu_fornecedores', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('documento', 18)->nullable()->unique(); // CPF ou CNPJ
            $table->boolean('agricultura_familiar')->default(false);
            $table->string('caf', 40)->nullable(); // Cadastro Nacional da Agricultura Familiar (antiga DAP)
            $table->string('telefone', 20)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        // escola_id nulo = almoxarifado central da Secretaria
        Schema::create('edu_estoque_movimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->nullable()->constrained('edu_escolas')->restrictOnDelete();
            $table->foreignId('genero_id')->constrained('edu_generos')->restrictOnDelete();
            $table->string('tipo', 20); // entrada | consumo | perda | transferencia | ajuste
            $table->decimal('quantidade', 12, 3); // positiva = entrada no local; negativa = saída
            $table->date('data');
            $table->decimal('valor_total', 14, 2)->nullable(); // somente compras
            $table->string('fonte', 20)->nullable(); // pnae | proprio | outro
            $table->foreignId('fornecedor_id')->nullable()->constrained('edu_fornecedores')->nullOnDelete();
            $table->string('documento', 60)->nullable(); // nota fiscal / guia
            $table->date('validade')->nullable();
            $table->uuid('transferencia')->nullable(); // liga as duas pernas de uma transferência
            $table->text('observacao')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['escola_id', 'genero_id']);
            $table->index('data');
        });

        Schema::create('edu_cardapios', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('publico', 120)->nullable(); // etapa / faixa etária / modalidade
            $table->date('inicio');
            $table->date('fim');
            $table->foreignId('nutricionista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('edu_cardapio_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cardapio_id')->constrained('edu_cardapios')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana'); // 1 = segunda ... 5 = sexta
            $table->string('refeicao', 20);
            $table->text('preparacao');
        });

        Schema::create('edu_refeicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('edu_escolas')->cascadeOnDelete();
            $table->date('data');
            $table->string('refeicao', 20);
            $table->unsignedInteger('quantidade');
            $table->text('observacao')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['escola_id', 'data', 'refeicao']);
        });
    }

    public function down(): void
    {
        foreach (['edu_refeicoes', 'edu_cardapio_itens', 'edu_cardapios', 'edu_estoque_movimentos', 'edu_fornecedores', 'edu_generos'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('edu_anos_letivos', fn (Blueprint $table) => $table->dropColumn(['pnae_valor_repassado', 'pnae_meta_agricultura_familiar']));
    }
};
