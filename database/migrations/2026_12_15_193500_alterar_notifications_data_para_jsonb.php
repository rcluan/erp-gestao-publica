<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Corrige bancos já migrados com notifications.data como text. */
return new class extends Migration
{
    public function up(): void
    {
        $tipo = DB::scalar("select data_type from information_schema.columns where table_schema = current_schema() and table_name = 'notifications' and column_name = 'data'");

        if ($tipo !== 'jsonb') {
            DB::statement('alter table notifications alter column data type jsonb using data::jsonb');
        }
    }

    public function down(): void
    {
        //
    }
};
