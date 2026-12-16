<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de documentos oficiais emitidos (declarações, boletins...) com código de verificação público. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_emitidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 14)->unique(); // XXXX-XXXX-XXXX
            $table->string('modulo', 40);
            $table->string('tipo', 60);
            $table->string('titulo');
            $table->nullableMorphs('referencia');
            $table->jsonb('resumo')->nullable(); // dados mínimos exibidos na verificação (LGPD)
            $table->char('hash', 64)->nullable(); // sha256 do PDF gerado
            $table->foreignId('emitido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_emitidos');
    }
};
