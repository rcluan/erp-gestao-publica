<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Funcionalidades opcionais contratadas em cada módulo (null = todas). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_modulos', function (Blueprint $table) {
            $table->jsonb('recursos')->nullable()->after('modulo');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_modulos', fn (Blueprint $table) => $table->dropColumn('recursos'));
    }
};
