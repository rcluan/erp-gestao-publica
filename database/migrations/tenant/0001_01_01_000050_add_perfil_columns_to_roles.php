<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Perfis de acesso editáveis pelo órgão: rótulo, descrição e módulo de origem (perfis padrão). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('rotulo', 120)->nullable();
            $table->text('descricao')->nullable();
            $table->string('modulo', 60)->nullable(); // perfil padrão de um módulo; null = criado pelo órgão
        });
    }

    public function down(): void
    {
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn(['rotulo', 'descricao', 'modulo']));
    }
};
