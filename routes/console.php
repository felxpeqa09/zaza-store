<?php

use App\Models\Payment;
use App\Support\Keepalive;
use App\Support\PublicTableSecurity;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('db:enable-rls', function (): int {
    app(PublicTableSecurity::class)->enable();
    $this->info('RLS habilitada en public.');

    return 0;
});

Artisan::command('supabase:keepalive', function (): int {
    try {
        $count = app(Keepalive::class)->maintain();
        $this->info("Productos activos: {$count}");

        return 0;
    } catch (Throwable $exception) {
        Log::error('Falló el keep-alive de PostgreSQL.', ['type' => $exception::class]);
        $this->error('Falló el keep-alive de PostgreSQL.');

        return 1;
    }
});

Artisan::command('orders:review-payments', function (): int {
    $count = 0;
    $payments = Payment::query()->where('proveedor', 'mercadopago')->where('estado', 'approved')
        ->whereIn('raw_payload->conciliacion', ['reserva_liberada', 'aprobacion_adicional'])
        ->with('order:id,referencia')->lazyById(100);

    foreach ($payments as $payment) {
        $this->line("{$payment->order->referencia} {$payment->provider_payment_id} {$payment->raw_payload['conciliacion']}");
        $count++;
    }

    $incidents = DB::table('payment_reconciliation_incidents')->whereNull('resolved_at')
        ->lazyById(100, column: 'provider_payment_id');
    foreach ($incidents as $incident) {
        $this->line(($incident->expected_reference ?? $incident->reference)." {$incident->provider_payment_id} {$incident->reason}");
    }

    $this->info("Cobros aprobados para revisar: {$count}");

    return 0;
})->purpose('Lista cobros aprobados que requieren conciliación manual');

Schedule::call(fn () => DB::table('cart_merges')->where('expires_at', '<=', now())->delete())
    ->name('cart-merges:prune')->daily()->onOneServer();

Schedule::command('supabase:keepalive')->everySixHours()->withoutOverlapping()->onOneServer();

Schedule::command('orders:release-expired')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
