<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cadastro único de pessoas e famílias do órgão (núcleo).
 * Reutilizado por todos os módulos: Assistência Social (famílias/CadÚnico),
 * Educação (alunos/responsáveis), Saúde (pacientes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('familias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_familiar', 20)->nullable()->unique(); // código familiar do CadÚnico
            $table->date('cadunico_atualizado_em')->nullable();
            $table->decimal('renda_familiar_total', 12, 2)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pessoas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('nome_social')->nullable();
            $table->string('cpf', 14)->nullable()->unique();
            $table->string('nis', 14)->nullable()->unique(); // NIS/PIS/NIT
            $table->string('cns', 18)->nullable()->unique(); // Cartão Nacional de Saúde
            $table->string('rg', 20)->nullable();
            $table->date('data_nascimento')->nullable();
            $table->char('sexo', 1)->nullable(); // F, M, I (ignorado)
            $table->string('raca_cor', 20)->nullable(); // classificação IBGE
            $table->string('nome_mae')->nullable();
            $table->string('nome_pai')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('email')->nullable();
            $table->boolean('possui_deficiencia')->default(false);
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->string('parentesco', 30)->nullable(); // relação com o responsável familiar
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nome');
            $table->index(['nome', 'data_nascimento']); // apoio à detecção de duplicidade
        });

        Schema::table('familias', function (Blueprint $table) {
            $table->foreignId('responsavel_id')->nullable()->after('id')->constrained('pessoas')->nullOnDelete();
        });

        // Endereço polimórfico: família (domicílio), pessoa, unidade...
        Schema::create('enderecos', function (Blueprint $table) {
            $table->id();
            $table->morphs('enderecavel');
            $table->string('cep', 9)->nullable();
            $table->string('logradouro')->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('municipio')->nullable();
            $table->string('municipio_ibge', 7)->nullable();
            $table->char('uf', 2)->nullable();
            $table->string('zona', 10)->nullable(); // urbana, rural
            $table->string('referencia')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enderecos');
        Schema::table('familias', fn (Blueprint $table) => $table->dropConstrainedForeignId('responsavel_id'));
        Schema::dropIfExists('pessoas');
        Schema::dropIfExists('familias');
    }
};
