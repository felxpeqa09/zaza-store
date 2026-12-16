<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre1')->nullable();
            $table->string('nombre2')->nullable();
            $table->string('apellido1')->nullable();
            $table->string('apellido2')->nullable();
            $table->string('nombre_completo')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->update([
            'nombre_completo' => DB::raw("COALESCE(NULLIF(SUBSTR(CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2), 1, 255), ''), nombre_completo, email)"),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre_completo')->nullable(false)->change();
            $table->dropColumn(['nombre1', 'nombre2', 'apellido1', 'apellido2']);
        });
    }
};
