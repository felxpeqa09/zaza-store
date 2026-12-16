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
        Schema::table('orders', function (Blueprint $table) {
            $table->timestampTz('preference_requested_at')->nullable();
        });

        DB::table('orders')->where('estado', 'PENDIENTE')->whereNotNull('checkout_token')
            ->whereNull('checkout_url')->whereNull('provider_preference_id')
            ->update(['preference_requested_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('preference_requested_at');
        });
    }
};
