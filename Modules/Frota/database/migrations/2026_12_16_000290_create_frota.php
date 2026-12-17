<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frota compartilhada do órgão: veículos, condutores, rotas recorrentes e viagens pontuais.
 * Os módulos consumidores (Educação, Saúde...) penduram os passageiros nas próprias tabelas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frota_veiculos', function (Blueprint $table) {
            $table->id();
            $table->string('placa', 10)->unique();
            $table->string('descricao', 120); // marca/modelo
            $table->string('tipo', 30); // Frota::TIPOS_VEICULO
            $table->unsignedSmallInteger('capacidade'); // lugares (passageiros)
            $table->unsignedSmallInteger('ano_fabricacao')->nullable();
            $table->string('renavam', 11)->nullable();
            $table->string('propriedade', 20)->default('proprio'); // Frota::PROPRIEDADES
            $table->string('empresa', 150)->nullable(); // locadora/contratada
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->nullOnDelete(); // lotação
            $table->boolean('acessivel')->default(false);
            $table->date('vistoria_validade')->nullable(); // transporte escolar: inspeção semestral (CTB art. 136, II)
            $table->boolean('ativo')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('frota_motoristas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('cpf', 14)->nullable()->unique();
            $table->string('telefone', 20)->nullable();
            $table->string('vinculo', 20)->default('servidor'); // servidor | terceirizado
            $table->string('cnh_numero', 20)->nullable();
            $table->string('cnh_categoria', 3)->nullable();
            $table->date('cnh_validade')->nullable();
            $table->date('curso_escolar_validade')->nullable(); // curso de transporte escolar (CTB art. 138, V)
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('frota_rotas', function (Blueprint $table) {
            $table->id();
            $table->string('finalidade', 30)->index(); // Finalidades (escolar, saude, administrativa...)
            $table->string('codigo', 20);
            $table->string('nome', 150);
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->nullOnDelete(); // secretaria responsável
            $table->string('turno', 20)->nullable();
            $table->jsonb('dias_semana')->nullable(); // [1..7], 1 = segunda
            $table->foreignId('veiculo_id')->nullable()->constrained('frota_veiculos')->nullOnDelete();
            $table->foreignId('motorista_id')->nullable()->constrained('frota_motoristas')->nullOnDelete();
            $table->decimal('km_diario', 7, 1)->nullable(); // ida + volta
            $table->string('saida_prevista', 5)->nullable(); // HH:MM
            $table->text('itinerario')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('frota_viagens', function (Blueprint $table) {
            $table->id();
            $table->string('finalidade', 30)->index();
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->nullOnDelete(); // solicitante
            $table->string('motivo', 200);
            $table->string('origem', 150);
            $table->string('destino', 150);
            $table->dateTime('saida_em');
            $table->dateTime('retorno_previsto_em');
            $table->foreignId('veiculo_id')->nullable()->constrained('frota_veiculos')->nullOnDelete();
            $table->foreignId('motorista_id')->nullable()->constrained('frota_motoristas')->nullOnDelete();
            $table->unsignedSmallInteger('passageiros')->nullable();
            $table->string('situacao', 20)->default('agendada'); // agendada | realizada | cancelada
            $table->unsignedInteger('km_saida')->nullable();
            $table->unsignedInteger('km_retorno')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->index(['saida_em', 'retorno_previsto_em']);
        });
    }

    public function down(): void
    {
        foreach (['frota_viagens', 'frota_rotas', 'frota_motoristas', 'frota_veiculos'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
