<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estrutura organizacional e usuários do órgão (schema do tenant).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Secretarias, departamentos, unidades de atendimento (CRAS, escola, UBS...)
        Schema::create('unidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->string('nome');
            $table->string('sigla', 30)->nullable();
            $table->string('tipo', 40)->default('departamento'); // secretaria, departamento, cras, creas, escola, ubs...
            $table->string('cnpj', 18)->nullable();
            $table->string('codigo_externo', 30)->nullable(); // ex.: código CRAS no CadSUAS, INEP, CNES
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('cpf', 14)->nullable()->unique();
            $table->string('matricula', 30)->nullable();
            $table->string('cargo')->nullable();
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->boolean('ativo')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamp('ultimo_acesso_em')->nullable();
            $table->timestamps();
        });

        // Usuário pode atuar em várias unidades (ex.: técnico que atende em 2 CRAS)
        Schema::create('unidade_user', function (Blueprint $table) {
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['unidade_id', 'user_id']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('unidade_user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('unidades');
    }
};
