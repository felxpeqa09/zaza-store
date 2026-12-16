<?php

namespace App\Services;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentReconciliation
{
    public function apply(PaymentStatus $status, ?string $expectedReference = null): bool
    {
        return DB::transaction(function () use ($status, $expectedReference): bool {
            $order = Order::query()->where('referencia', $status->reference)->lockForUpdate()->first();
            if (! $order || ($expectedReference !== null && $expectedReference !== $status->reference)
                || $status->amount !== (string) $order->total || $status->currency !== 'COP' || ! $status->correctCollector
                || ! preg_match('/^[a-z_]{1,40}$/D', $status->status)) {
                Log::warning('Pago Mercado Pago discrepante.', ['payment_id' => $status->id, 'order_id' => $order?->id]);

                return $this->recordIncident($status, $expectedReference, 'datos_discrepantes');
            }

            $payment = $this->attempt($order, $status);
            if ($payment->order_id !== $order->id) {
                return $this->recordIncident($status, $expectedReference, 'pedido_distinto');
            }

            $previous = CarbonImmutable::make($payment->raw_payload['date_last_updated'] ?? null);
            if (($previous && (! $status->updatedAt || $status->updatedAt->lt($previous)))
                || ($payment->estado === 'approved' && in_array($status->status, ['pending', 'in_process', 'rejected', 'cancelled'], true))) {
                return true;
            }

            $financialExceptions = ['refunded', 'charged_back', 'in_mediation'];
            if ($previous && $status->updatedAt?->equalTo($previous) && $payment->estado !== $status->status
                && in_array($payment->estado, $financialExceptions, true)) {
                return $this->recordIncident($status, $expectedReference, 'estados_simultaneos');
            }

            $reason = $payment->raw_payload['conciliacion'] ?? null;
            if ($reason === null && $status->status === 'approved' && $order->approved_payment_id !== $status->id) {
                $reason = $this->approve($order, $status);
            }
            if ($order->approved_payment_id === $status->id && $payment->estado !== $status->status
                && in_array($status->status, $financialExceptions, true)) {
                Log::warning('Cambio financiero en un pedido con pago aprobado.', [
                    'order_id' => $order->id, 'payment_id' => $status->id, 'status' => $status->status,
                ]);
            }
            $payment->update(['estado' => $status->status, 'raw_payload' => [
                'date_last_updated' => $status->updatedAt?->toISOString(),
                'date_approved' => $status->approvedAt?->toISOString(),
                'payment_method_id' => $status->method, 'payment_type_id' => $status->type,
                'conciliacion' => $reason,
            ]]);
            DB::table('payment_reconciliation_incidents')->where('provider_payment_id', $status->id)
                ->whereNull('resolved_at')->where(fn ($query) => $query->whereNull('expected_reference')
                ->orWhere('expected_reference', $status->reference))->update(['resolved_at' => now()]);

            return true;
        }, 3);
    }

    private function attempt(Order $order, PaymentStatus $status): Payment
    {
        return Payment::query()->firstOrCreate([
            'proveedor' => 'mercadopago', 'provider_payment_id' => $status->id,
        ], [
            'order_id' => $order->id, 'estado' => $status->status,
            'importe' => $order->total, 'moneda' => 'COP', 'raw_payload' => [],
        ]);
    }

    private function recordIncident(PaymentStatus $status, ?string $expectedReference, string $reason): bool
    {
        DB::table('payment_reconciliation_incidents')->upsert([[
            'provider_payment_id' => $status->id,
            'reference' => mb_substr($status->reference, 0, 255),
            'expected_reference' => $expectedReference,
            'reason' => $reason,
            'last_seen_at' => now(),
            'resolved_at' => null,
        ]], ['provider_payment_id'], ['reference', 'expected_reference', 'reason', 'last_seen_at', 'resolved_at']);

        return false;
    }

    private function approve(Order $order, PaymentStatus $status): ?string
    {
        if ($order->estado !== 'PENDIENTE' || ! $order->stock_reserved_until) {
            $reason = $order->approved_payment_id ? 'aprobacion_adicional' : 'reserva_liberada';
            Log::warning('Pago Mercado Pago requiere conciliación.', [
                'order_id' => $order->id, 'payment_id' => $status->id, 'reason' => $reason,
            ]);

            return $reason;
        }

        $order->update([
            'estado' => 'PAGADO', 'approved_payment_id' => $status->id, 'medio_pago' => $status->method,
            'forma_pago' => $status->type, 'fecha_pago' => $status->approvedAt?->setTimezone(config('app.timezone')) ?? now(),
            'stock_reserved_until' => null,
        ]);
        $order->loadMissing('user');
        // La entrada de la cola se confirma junto con el pago. El proceso de cola solo puede leerla después de confirmar la transacción.
        Mail::to($order->user->email)->queue((new OrderConfirmation($order))
            ->onConnection('database')->beforeCommit());

        return null;
    }
}
