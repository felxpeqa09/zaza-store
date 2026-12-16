<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestampTz('checkout_closed_at')->nullable();
        });

        $now = now();
        DB::table('orders')->where('estado', 'PENDIENTE')->whereNotNull('checkout_token')
            ->where('stock_reserved_until', '<=', $now)->update(['checkout_closed_at' => $now]);

        DB::statement('DROP INDEX orders_one_pending_checkout');
        DB::statement("CREATE UNIQUE INDEX orders_one_pending_checkout ON orders (user_id) WHERE estado = 'PENDIENTE' AND checkout_token IS NOT NULL AND stock_reserved_until IS NOT NULL AND checkout_closed_at IS NULL");
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE orders IN SHARE MODE');
        $duplicateUser = DB::table('orders')->select('user_id')->where('estado', 'PENDIENTE')->whereNotNull('checkout_token')
            ->groupBy('user_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicateUser) {
            throw new RuntimeException('Resuelve los usuarios con varios pedidos pendientes antes de revertir el índice de checkout.');
        }

        DB::statement('DROP INDEX orders_one_pending_checkout');
        DB::statement("CREATE UNIQUE INDEX orders_one_pending_checkout ON orders (user_id) WHERE estado = 'PENDIENTE' AND checkout_token IS NOT NULL");

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('checkout_closed_at');
        });
    }
};
