<?php

namespace App\Services;

use App\Models\Order;
use App\Payments\GatewayUnavailable;
use App\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpiredOrderService
{
    public function __construct(
        private PaymentGateway $gateway,
        private PaymentReconciliation $payments,
        private StockReservationService $stock,
    ) {}

    public function release(Order $order): bool
    {
        if ($this->releaseWithoutPreference($order)) {
            return true;
        }

        $ids = $order->payments()->where('proveedor', 'mercadopago')->pluck('provider_payment_id')->all();
        // Si falta el ID de la preferencia, es posible que se haya perdido la respuesta de creación.
        $ids = array_unique([...$ids, ...$this->gateway->findPaymentIds($order->referencia)]);
        foreach ($ids as $id) {
            if (! $this->payments->apply($this->gateway->getTransactionStatus((string) $id), $order->referencia)) {
                throw new GatewayUnavailable('Un pago discrepante requiere revisión.');
            }
        }

        return DB::transaction(function () use ($order, $ids): bool {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($current->estado !== 'PENDIENTE' || ! $current->stock_reserved_until?->isPast()) {
                return false;
            }
            $known = $current->payments()->where('proveedor', 'mercadopago')->pluck('provider_payment_id')->all();
            if (array_diff($known, $ids)) {
                return false;
            }
            $activeAttempts = $current->payments()->where('proveedor', 'mercadopago')
                ->whereNotIn('estado', ['approved', 'rejected', 'cancelled', 'refunded', 'charged_back'])
                ->pluck('provider_payment_id');
            if ($activeAttempts->isNotEmpty()) {
                if ($current->stock_reserved_until->copy()->addDay()->isFuture()) {
                    return false;
                }

                Log::warning('Reserva liberada con pagos todavía en proceso.', [
                    'order_id' => $current->id, 'payment_ids' => $activeAttempts->all(),
                ]);
            }
            $this->stock->release($current);

            return true;
        }, 3);
    }

    public function releaseWithoutPreference(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($current->estado !== 'PENDIENTE' || ! $current->stock_reserved_until?->isPast()
                || $current->preference_requested_at !== null || $current->provider_preference_id !== null
                || $current->checkout_url !== null || $current->payments()->exists()) {
                return false;
            }

            $this->stock->release($current);

            return true;
        }, 3);
    }
}
