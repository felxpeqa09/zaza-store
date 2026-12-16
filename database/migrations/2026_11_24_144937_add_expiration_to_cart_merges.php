<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_merges', fn (Blueprint $table) => $table->timestampTz('expires_at')->nullable()->index());
        DB::table('cart_merges')->update(['expires_at' => now()->addMinutes(max(1440, config('session.lifetime') * 2))]);
    }

    public function down(): void
    {
        Schema::table('cart_merges', fn (Blueprint $table) => $table->dropColumn('expires_at'));
    }
};
