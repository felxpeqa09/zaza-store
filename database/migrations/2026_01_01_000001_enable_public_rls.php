<?php

use App\Support\PublicTableSecurity;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(PublicTableSecurity::class)->enable();
    }

    public function down(): void
    {
        // Conserva RLS en las tablas del esquema public que permanecen tras revertir la migración.
    }
};
