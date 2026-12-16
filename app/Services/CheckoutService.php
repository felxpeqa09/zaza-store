<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Payments\CheckoutRejected;
use App\Payments\GatewayUnavailable;
use App\Payments\PaymentGateway;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private StockReservationService $stock, private PaymentGateway $gateway, private CartService $cart) {}

    public function pending(User $user): ?Order
    {
        return $user->orders()->where('estado', 'PENDIENTE')->whereNotNull('checkout_token')
            ->whereNull('checkout_closed_at')->where('stock_reserved_until', '>', now())->latest('id')->first();
    }

    public function available(): bool
    {
        try {
            $this->gateway->assertReady();

            return true;
        } catch (GatewayUnavailable) {
            return false;
        }
    }

    public function start(User $user, string $token, array $shipping): Order
    {
        return DB::transaction(function () use ($user, $token, $shipping): Order {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing = $user->orders()->where('checkout_token', $token)->first() ?? $this->pending($user);
            if ($existing) {
                return $existing;
            }

            $cart = $user->cart()->first();
            $quantities = $cart?->items()->pluck('cantidad', 'product_variant_id')->all() ?? [];
            if ($quantities === []) {
                throw ValidationException::withMessages(['carrito' => 'Tu carrito está vacío.']);
            }

            $this->gateway->assertReady();
            $now = now();
            $user->orders()->where('estado', 'PENDIENTE')->whereNotNull('checkout_token')
                ->whereNull('checkout_closed_at')->where('stock_reserved_until', '<=', $now)
                ->update(['checkout_closed_at' => $now]);

            [$items, $total] = $this->stock->reserve($quantities);
            $order = $user->orders()->create([
                'referencia' => 'ZAZA-'.Str::ulid(), 'checkout_token' => $token,
                'estado' => 'PENDIENTE', 'total' => $total, 'datos_envio' => $shipping,
                'stock_reserved_until' => now()->addMinutes(30),
            ]);
            $order->items()->createMany($items);
            $cart->items()->delete();

            return $order;
        }, 3);
    }

    public function preference(Order $order): ?string
    {
        try {
            return Cache::lock('checkout:preference:'.$order->id, 30)->block(10, function () use ($order): ?string {
                $order->refresh();
                if (! $this->payable($order)) {
                    return null;
                }
                if ($order->checkout_url) {
                    return $order->checkout_url;
                }

                $this->gateway->assertReady();
                $claimed = Order::query()->whereKey($order->id)->whereNull('preference_requested_at')
                    ->where('estado', 'PENDIENTE')->whereNull('checkout_closed_at')->where('stock_reserved_until', '>', now())
                    ->update(['preference_requested_at' => now()]);
                if ($claimed) {
                    try {
                        $preference = $this->gateway->createCheckout($order->load('items'));
                    } catch (CheckoutRejected $error) {
                        $this->cancelRejectedCheckout($order);

                        throw $error;
                    } catch (GatewayUnavailable $error) {
                        Log::warning('Resultado incierto al crear la preferencia de pago.', ['order_id' => $order->id]);

                        throw $error;
                    }
                } else {
                    $preference = $this->gateway->recoverCheckout($order);
                    if ($preference === null) {
                        throw new GatewayUnavailable('La preferencia de pago está pendiente de conciliación.');
                    }
                }

                return DB::transaction(function () use ($order, $preference): ?string {
                    $current = Order::query()->lockForUpdate()->findOrFail($order->id);
                    if (! $this->payable($current)) {
                        return null;
                    }

                    $current->update(['provider_preference_id' => $preference->id, 'checkout_url' => $preference->url]);

                    return $preference->url;
                }, 3);
            });
        } catch (LockTimeoutException) {
            throw new GatewayUnavailable('Ya se está preparando este pago.');
        }
    }

    private function cancelRejectedCheckout(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $user = User::query()->lockForUpdate()->findOrFail($order->user_id);
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($current->estado !== 'PENDIENTE' || $current->stock_reserved_until === null
                || $current->provider_preference_id !== null || $current->checkout_url !== null || $current->payments()->exists()) {
                return;
            }

            $items = $current->items()->whereNotNull('product_variant_id')->pluck('cantidad', 'product_variant_id')->all();
            $this->stock->release($current, 'CANCELADO');
            $this->cart->restoreReleasedItems($user, $items);
        }, 3);
    }

    public function payable(Order $order): bool
    {
        return $order->estado === 'PENDIENTE' && $order->checkout_closed_at === null
            && $order->stock_reserved_until?->isFuture() === true;
    }
}
