<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Payments\GatewayUnavailable;
use App\Services\ExpiredOrderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReleaseExpiredOrders extends Command
{
    protected $signature = 'orders:release-expired';

    protected $description = 'Concilia pagos y libera las reservas vencidas de pedidos pendientes';

    public function handle(ExpiredOrderService $orders): int
    {
        $failures = 0;
        $released = 0;
        $expired = Order::query()->where('estado', 'PENDIENTE')->where('stock_reserved_until', '<=', now());
        (clone $expired)->whereNull('preference_requested_at')->whereNull('provider_preference_id')
            ->whereNull('checkout_url')->whereDoesntHave('payments')
            ->eachById(function (Order $order) use ($orders, &$released): void {
                $released += (int) $orders->releaseWithoutPreference($order);
            }, 100);

        $due = $expired->where(fn ($query) => $query->whereNull('reconciliation_retry_at')
            ->orWhere('reconciliation_retry_at', '<=', now()))
            ->orderByRaw('reconciliation_retry_at ASC NULLS FIRST')->orderBy('id')->limit(100)->get();
        foreach ($due as $order) {
            try {
                $released += (int) $orders->release($order);
                Order::query()->whereKey($order->id)->where('estado', 'PENDIENTE')->update([
                    'reconciliation_failures' => 0,
                    'reconciliation_retry_at' => now()->addMinutes(5),
                ]);
            } catch (GatewayUnavailable) {
                $failures++;
                $attempt = min(5, $order->reconciliation_failures + 1);
                $retryAt = now()->addMinutes([5, 10, 20, 40, 60][$attempt - 1]);
                Order::query()->whereKey($order->id)->where('estado', 'PENDIENTE')->update([
                    'reconciliation_failures' => $attempt,
                    'reconciliation_retry_at' => $retryAt,
                ]);
                if ($attempt === 1 || $order->stock_reserved_until->copy()->addDay()->isPast()) {
                    Log::warning('Conciliación de vencimiento aplazada; revisa si el problema persiste.', [
                        'order_id' => $order->id,
                        'retry_at' => $retryAt->toIso8601String(),
                    ]);
                }
            }
        }

        $this->info("Reservas liberadas: {$released}. Conciliaciones aplazadas: {$failures}.");

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
