<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nacionalidade, naturalidade e tipos de deficiência (Censo Escolar, CadÚnico, Saúde). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pessoas', function (Blueprint $table) {
            $table->string('nacionalidade', 15)->default('brasileira')->after('raca_cor'); // Pessoa::NACIONALIDADES
            $table->string('pais_nacionalidade', 60)->nullable()->after('nacionalidade');
            $table->char('municipio_nascimento_ibge', 7)->nullable()->after('pais_nacionalidade');
            $table->jsonb('deficiencias')->nullable()->after('possui_deficiencia'); // Pessoa::DEFICIENCIAS
        });
    }

    public function down(): void
    {
        Schema::table('pessoas', function (Blueprint $table) {
            $table->dropColumn(['nacionalidade', 'pais_nacionalidade', 'municipio_nascimento_ibge', 'deficiencias']);
        });
    }
};
