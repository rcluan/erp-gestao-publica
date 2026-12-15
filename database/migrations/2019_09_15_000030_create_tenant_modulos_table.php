<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulos licenciados por órgão (o que o contrato cobre).
 * Fica no schema central: é dado comercial da plataforma, não do órgão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_modulos', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('modulo', 60); // slug do módulo, ex.: assistencia-social
            $table->boolean('ativo')->default(true);
            $table->date('valido_ate')->nullable(); // fim da vigência contratual
            $table->timestamps();

            $table->unique(['tenant_id', 'modulo']);
            $table->foreign('tenant_id')->references('id')->on('tenants')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_modulos');
    }
};
