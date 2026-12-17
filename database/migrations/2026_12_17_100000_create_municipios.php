<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Municípios do IBGE (schema central, compartilhado por todos os órgãos).
 * Fonte: database/data/municipios_ibge.csv, extraído da API de localidades do IBGE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table) {
            $table->char('codigo', 7)->primary();
            $table->string('nome', 80);
            $table->char('uf', 2);
            $table->string('nome_busca', 80)->index(); // minúsculo, sem acento
            $table->index(['uf', 'nome']);
        });

        $arquivo = fopen(database_path('data/municipios_ibge.csv'), 'r');
        fgetcsv($arquivo); // cabeçalho
        $lote = [];
        while (($linha = fgetcsv($arquivo)) !== false) {
            $lote[] = ['codigo' => $linha[0], 'nome' => $linha[1], 'uf' => $linha[2], 'nome_busca' => Str::lower(Str::ascii($linha[1]))];
            if (count($lote) === 1000) {
                DB::table('municipios')->insert($lote);
                $lote = [];
            }
        }
        if ($lote) {
            DB::table('municipios')->insert($lote);
        }
        fclose($arquivo);
    }

    public function down(): void
    {
        Schema::dropIfExists('municipios');
    }
};
