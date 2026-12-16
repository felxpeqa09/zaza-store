<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_reconciliation_incidents', function (Blueprint $table): void {
            $table->string('provider_payment_id', 40)->primary();
            $table->string('reference', 255);
            $table->string('expected_reference', 255)->nullable();
            $table->string('reason', 40);
            $table->timestampTz('last_seen_at');
            $table->timestampTz('resolved_at')->nullable();
        });
        DB::statement('ALTER TABLE public.payment_reconciliation_incidents ENABLE ROW LEVEL SECURITY');

        Schema::table('orders', function (Blueprint $table): void {
            $table->timestampTz('reconciliation_retry_at')->nullable();
            $table->unsignedSmallInteger('reconciliation_failures')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['reconciliation_retry_at', 'reconciliation_failures']);
        });
        Schema::dropIfExists('payment_reconciliation_incidents');
    }
};
