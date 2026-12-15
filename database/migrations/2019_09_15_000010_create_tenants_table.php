<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();

            // Identificação do órgão contratante
            $table->string('nome');
            $table->string('tipo', 30)->default('prefeitura'); // prefeitura, secretaria, autarquia, camara, consorcio, estado
            $table->string('cnpj', 18)->nullable()->unique();
            $table->char('uf', 2)->nullable();
            $table->string('municipio_ibge', 7)->nullable();
            $table->boolean('ativo')->default(true);

            $table->timestamps();
            $table->json('data')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
}
