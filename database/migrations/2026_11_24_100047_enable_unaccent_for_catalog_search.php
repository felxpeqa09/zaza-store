<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent WITH SCHEMA public');
        }
    }

    public function down(): void
    {
        // Conserva la extensión porque puede existir desde antes o tener otros consumidores.
    }
};
