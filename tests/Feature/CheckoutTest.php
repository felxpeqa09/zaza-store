<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\PostgresTestCase;

class CheckoutTest extends PostgresTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://zaza.example.test',
            'mercadopago.environment' => 'test',
            'mercadopago.access_token' => 'token-simulado',
            'mercadopago.webhook_secret' => 'firma-simulada',
        ]);
        Http::preventStrayRequests();
    }

    public function test_checkout_uses_cop_snapshots_and_recovers_a_lost_preference_without_reserving_twice(): void
    {
        $this->freezeSecond();
        Http::fake([
            'https://api.mercadopago.com/checkout/preferences' => Http::response([], 503),
            'https://api.mercadopago.com/checkout/preferences/search*' => Http::sequence()
                ->push(['total' => 0, 'elements' => []])
                ->push(['total' => 1, 'elements' => [['id' => 'PREF-TEST']]]),
            'https://api.mercadopago.com/checkout/preferences/PREF-TEST' => fn () => Http::response(
                $this->preference() + ['external_reference' => Order::sole()->referencia],
            ),
        ]);
        [$user, $variant] = $this->cart();
        $shipping = $this->shipping();
        $this->actingAs($user)->get('/checkout')->assertOk()->assertSee('Pagar con Mercado Pago')->assertSee('$190.000 COP');
        $this->post('/checkout', $shipping + ['total' => 1])->assertRedirect('/checkout');
        $order = Order::sole();
        $this->assertSame(now()->addMinutes(30)->timestamp, $order->stock_reserved_until->timestamp);
        $this->assertNull($order->provider_preference_id);
        $this->assertSame(0, $variant->fresh()->stock);

        $this->post('/checkout', $shipping)->assertRedirect('/checkout');
        $this->post('/checkout', $shipping)->assertStatus(303)->assertRedirect($this->preference()['sandbox_init_point']);
        $this->post('/checkout', $shipping)->assertStatus(303)->assertRedirect($this->preference()['sandbox_init_point']);
        $this->post('/checkout', [...$shipping, 'checkout_token' => (string) Str::uuid()])->assertStatus(303);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertSame('PREF-TEST', $order->fresh()->provider_preference_id);
        $this->assertSame(190000, $order->total);
        $this->assertSame(0, $variant->fresh()->stock);
        Http::assertSentCount(4);
        $this->assertCount(1, Http::recorded(fn ($request) => $request->method() === 'POST'));
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['items'][0]['unit_price'] === 190000
            && $request['items'][0]['currency_id'] === 'COP'
            && $request['external_reference'] === $order->referencia
            && str_starts_with($request['notification_url'], 'https://zaza.example.test/webhooks/mercadopago')
            && $request['back_urls']['success'] === 'https://zaza.example.test/pedidos/'.$order->id.'/resultado'
            && $request['expires'] === true);
    }

    public function test_browser_return_does_not_accredit_and_order_access_is_scoped(): void
    {
        [$user] = $this->cart();
        $this->get('/checkout')->assertRedirect(route('login'));
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->get('/checkout')->assertRedirect(route('verification.notice'));
        $order = $this->order($user);
        $this->actingAs($user)->get(route('orders.result', $order).'?status=approved&payment_id=1')
            ->assertOk()->assertSee('Estamos verificando tu pago');
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->get(route('orders.result', $order))->assertForbidden();
        $other->is_admin = true;
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Camisa de prueba');
        Http::assertNothingSent();
    }

    public function test_webhook_checks_signature_reference_amount_currency_and_receiver(): void
    {
        [$user] = $this->cart();
        $order = $this->order($user);
        Http::fake([
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order, extra: ['external_reference' => 'no-coincide']))
                ->push($this->payment($order, extra: ['transaction_amount' => 1900]))
                ->push($this->payment($order, extra: ['transaction_amount' => 190000.01]))
                ->push($this->payment($order, extra: ['currency_id' => 'USD']))
                ->push($this->payment($order, extra: ['collector_id' => 99])),
        ]);
        $this->notification($order, signature: 'incorrecta')->assertUnauthorized();
        Http::assertNothingSent();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->notification($order)->assertOk();
        }
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_pending_payment_can_be_approved_and_duplicates_enqueue_one_confirmation(): void
    {
        $this->freezeSecond();
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        $approvedAt = now()->utc();
        Http::fake([
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order, 'pending'))
                ->push($this->payment($order, extra: ['date_approved' => $approvedAt->toIso8601String()]))
                ->push($this->payment($order)),
            'https://api.mercadopago.com/v1/payments/101' => Http::response($this->payment($order, 'rejected', '101')),
            'https://api.mercadopago.com/v1/payments/102' => Http::response($this->payment($order, 'approved', '102')),
        ]);
        $this->notification($order)->assertOk();
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $this->notification($order)->assertOk();
        $this->notification($order)->assertOk();
        $this->notification($order, '101')->assertOk();
        $this->notification($order, '102')->assertOk();

        $this->assertSame('PAGADO', $order->fresh()->estado);
        $this->assertSame('100', $order->fresh()->approved_payment_id);
        $this->assertSame($approvedAt->timestamp, $order->fresh()->fecha_pago->timestamp);
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('payments', 3);
        $this->assertArrayNotHasKey('card', Payment::query()->where('provider_payment_id', '100')->sole()->raw_payload);
        $this->assertSame('approved', Payment::query()->where('provider_payment_id', '100')->sole()->estado);
        $this->assertSame('aprobacion_adicional', Payment::query()->where('provider_payment_id', '102')->sole()->raw_payload['conciliacion']);
        $this->actingAs($user)->get(route('orders.result', $order))->assertOk()->assertSee('Pago confirmado');
    }

    public function test_expiration_releases_once_and_late_approval_requires_reconciliation(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        $this->travel(31)->minutes();
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [], 'paging' => ['total' => 0]]),
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::response($this->payment($order)),
        ]);
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame(1, $variant->fresh()->stock);
        $this->notification($order)->assertOk();
        $this->assertSame('EXPIRADO', $order->fresh()->estado);
        $this->assertSame('reserva_liberada', Payment::sole()->raw_payload['conciliacion']);
        $this->artisan('orders:review-payments')
            ->expectsOutput("{$order->referencia} 100 reserva_liberada")->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_expiration_queries_known_and_discovered_attempts_before_releasing(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [['id' => 101]], 'paging' => ['total' => 1]]),
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order, 'pending'))->push($this->payment($order, 'rejected')),
            'https://api.mercadopago.com/v1/payments/101' => Http::response($this->payment($order, id: '101')),
        ]);
        $this->notification($order)->assertOk();
        $this->travel(31)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('PAGADO', $order->fresh()->estado);
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_active_payment_keeps_stock_reserved_after_checkout_expires(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [['id' => 100]], 'paging' => ['total' => 1]]),
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order, 'pending'))->push($this->payment($order)),
        ]);

        $this->travel(31)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $this->assertSame(0, $variant->fresh()->stock);

        $this->notification($order)->assertOk();
        $this->assertSame('PAGADO', $order->fresh()->estado);
    }

    public function test_expiration_releases_stock_when_the_extra_payment_window_ends(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [['id' => 100]], 'paging' => ['total' => 1]]),
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::response($this->payment($order, 'pending')),
        ]);

        $this->travelTo($order->stock_reserved_until->copy()->addDay()->subSecond());
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame(0, $variant->fresh()->stock);

        $this->travel(5)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('EXPIRADO', $order->fresh()->estado);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_preference_migration_routes_old_unconfirmed_checkouts_to_recovery(): void
    {
        [$user] = $this->cart();
        $order = $this->order($user);
        $this->assertNotNull($order->checkout_token);
        $migration = require database_path('migrations/2026_11_24_141720_add_preference_requested_at_to_orders_table.php');

        $migration->down();
        $migration->up();

        $this->assertNotNull($order->fresh()->preference_requested_at);
    }

    public function test_checkout_surfaces_refunds_and_rejects_a_payment_from_another_mode(): void
    {
        [$user] = $this->cart();
        $order = $this->order($user);
        Http::fake([
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order, extra: ['live_mode' => true]))
                ->push($this->payment($order))
                ->push($this->payment($order, 'refunded', extra: ['date_last_updated' => now()->addMinute()->toIso8601String()])),
        ]);

        $this->notification($order)->assertStatus(503);
        $this->assertDatabaseCount('payments', 0);
        $this->notification($order)->assertOk();
        $this->notification($order)->assertOk();

        $this->assertSame('refunded', Payment::sole()->estado);
        $this->assertSame('PAGADO', $order->fresh()->estado);
        $this->actingAs($user)->get(route('orders.result', $order))
            ->assertOk()->assertSee('Pago reembolsado')->assertDontSee('Pago confirmado');
    }

    public function test_definitively_rejected_preference_closes_order_and_restores_cart(): void
    {
        [$user, $variant] = $this->cart();
        Http::fake([
            'https://api.mercadopago.com/checkout/preferences' => Http::sequence()
                ->pushStatus(400)->push($this->preference()),
        ]);

        $this->actingAs($user)->post('/checkout', $this->shipping())->assertSessionHasErrors('pago');
        $this->assertSame('CANCELADO', Order::sole()->estado);
        $this->assertSame(1, $variant->fresh()->stock);
        $this->assertSame(1, $user->cart->items()->sole()->cantidad);

        $this->post('/checkout', $this->shipping())->assertRedirect($this->preference()['sandbox_init_point']);
        $this->assertDatabaseCount('orders', 2);
        Http::assertSentCount(2);
    }

    public function test_discrepant_payment_is_reviewable_and_keeps_expired_stock_reserved(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        $this->travel(31)->minutes();
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [['id' => 100]], 'paging' => ['total' => 1]]),
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::response($this->payment($order, extra: ['transaction_amount' => 1900])),
        ]);

        $this->artisan('orders:release-expired')->assertFailed();
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $this->assertSame(0, $variant->fresh()->stock);
        $this->artisan('orders:review-payments')
            ->expectsOutput("{$order->referencia} 100 datos_discrepantes")->assertSuccessful();
    }

    public function test_approval_does_not_overwrite_refund_with_same_provider_timestamp(): void
    {
        [$user] = $this->cart();
        $order = $this->order($user);
        $this->freezeSecond();
        Http::fake([
            'https://api.mercadolibre.com/users/me' => Http::response(['id' => 72]),
            'https://api.mercadopago.com/v1/payments/100' => Http::sequence()
                ->push($this->payment($order))
                ->push($this->payment($order, 'refunded'))
                ->push($this->payment($order)),
        ]);

        $this->notification($order)->assertOk();
        $this->notification($order)->assertOk();
        $this->notification($order)->assertOk();

        $this->assertSame('refunded', Payment::sole()->estado);
        $this->assertDatabaseHas('payment_reconciliation_incidents', [
            'provider_payment_id' => '100', 'reason' => 'estados_simultaneos', 'resolved_at' => null,
        ]);
    }

    public function test_checkout_without_credentials_keeps_the_cart_and_does_not_create_an_order(): void
    {
        [$user, $variant] = $this->cart();
        config(['mercadopago.access_token' => null, 'mercadopago.webhook_secret' => null]);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee('El pago en línea no está disponible')->assertDontSee('Pagar con Mercado Pago');
        $this->post('/checkout', $this->shipping())->assertRedirect('/checkout')->assertSessionHasErrors('pago');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $variant->fresh()->stock);
        Http::assertNothingSent();
    }

    public function test_expired_order_without_a_payment_attempt_releases_without_credentials(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user, preferenceRequested: false);
        config(['mercadopago.access_token' => null, 'mercadopago.webhook_secret' => null]);
        $this->travel(31)->minutes();

        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('EXPIRADO', $order->fresh()->estado);
        $this->assertSame(1, $variant->fresh()->stock);
        Http::assertNothingSent();
    }

    public function test_expired_order_in_reconciliation_does_not_block_a_new_cart(): void
    {
        [$user, $variant] = $this->cart();
        $first = $this->order($user);
        $this->travel(31)->minutes();
        $variant->increment('stock');
        $user->cart->items()->create(['product_variant_id' => $variant->id, 'cantidad' => 1]);
        Http::fake([
            'https://api.mercadopago.com/checkout/preferences' => Http::response($this->preference()),
        ]);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee($first->referencia)->assertSee('Pagar con Mercado Pago');
        $this->post('/checkout', $this->shipping())->assertStatus(303)
            ->assertRedirect($this->preference()['sandbox_init_point']);
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame('PENDIENTE', $first->fresh()->estado);
        $this->assertNotNull($first->fresh()->checkout_closed_at);

        $migration = require database_path('migrations/2026_11_24_143503_distinguish_closed_checkouts_from_active_orders.php');
        try {
            DB::transaction(fn () => $migration->down());
            $this->fail('La reversión debe detenerse con dos pedidos pendientes del mismo usuario.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Resuelve los usuarios con varios pedidos pendientes', $exception->getMessage());
        }

        $this->actingAs($user)->post('/checkout', $this->shipping())->assertStatus(303);
        $this->assertDatabaseCount('orders', 2);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [], 'paging' => ['total' => 0]]),
        ]);
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('EXPIRADO', $first->fresh()->estado);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_provider_unavailability_keeps_stock_reserved_until_reconciliation_can_run(): void
    {
        [$user, $variant] = $this->cart();
        $order = $this->order($user);
        $this->travel(31)->minutes();
        Http::fake([
            'https://api.mercadopago.com/v1/payments/search*' => Http::sequence()
                ->pushStatus(503)->push(['results' => [], 'paging' => ['total' => 0]]),
        ]);

        $this->artisan('orders:release-expired')->assertFailed();
        $this->assertSame('PENDIENTE', $order->fresh()->estado);
        $this->assertSame(0, $variant->fresh()->stock);
        $this->artisan('orders:release-expired')->assertSuccessful();
        Http::assertSentCount(1);
        $this->travel(5)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();
        $this->assertSame('EXPIRADO', $order->fresh()->estado);
        $this->assertSame(1, $variant->fresh()->stock);
    }

    public function test_concurrent_checkouts_cannot_both_reserve_the_last_unit(): void
    {
        [$first, $variant] = $this->cart();
        $second = User::factory()->create();
        $second->cart()->create()->items()->create(['product_variant_id' => $variant->id, 'cantidad' => 1]);
        $script = <<<'CODE'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            config(['app.url' => 'https://zaza.example.test', 'mercadopago.access_token' => 'fake', 'mercadopago.webhook_secret' => 'fake']);
            try {
                $app->make(App\Services\CheckoutService::class)->start(App\Models\User::findOrFail($argv[1]), Illuminate\Support\Str::uuid()->toString(), []);
                echo 'reserved';
            } catch (Illuminate\Validation\ValidationException) {
                echo 'unavailable';
            }
            CODE;
        $database = config('database.connections.pgsql');
        $env = [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_URL' => '',
            'DB_HOST' => $database['host'], 'DB_PORT' => (string) $database['port'],
            'DB_DATABASE' => $database['database'], 'DB_USERNAME' => $database['username'],
            'DB_PASSWORD' => $database['password'], 'DB_SSLMODE' => $database['sslmode'],
        ];
        $firstProcess = new Process([PHP_BINARY, '-r', $script, (string) $first->id], base_path(), $env);
        $secondProcess = new Process([PHP_BINARY, '-r', $script, (string) $second->id], base_path(), $env);
        $firstProcess->start();
        $secondProcess->start();
        $firstProcess->wait();
        $secondProcess->wait();
        $this->assertTrue($firstProcess->isSuccessful(), $firstProcess->getErrorOutput());
        $this->assertTrue($secondProcess->isSuccessful(), $secondProcess->getErrorOutput());
        $this->assertEqualsCanonicalizing(['reserved', 'unavailable'], [$firstProcess->getOutput(), $secondProcess->getOutput()]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(0, $variant->fresh()->stock);
    }

    private function order(User $user, bool $preferenceRequested = true): Order
    {
        $shipping = $this->shipping();

        $order = app(CheckoutService::class)->start($user, $shipping['checkout_token'], $shipping);
        if ($preferenceRequested) {
            Order::query()->whereKey($order->id)->update(['preference_requested_at' => now()]);
        }

        return $order->refresh();
    }

    private function cart(): array
    {
        $user = User::factory()->create();
        $category = Category::create(['nombre' => 'ROPA', 'slug' => 'ropa']);
        $product = $category->products()->create([
            'nombre' => 'Camisa de prueba', 'slug' => 'camisa-de-prueba', 'descripcion' => 'Camisa',
            'precio' => 190000, 'activo' => true,
        ]);
        $variant = $product->variants()->create(['stock' => 1, 'talla' => 'M']);
        $user->cart()->create()->items()->create(['product_variant_id' => $variant->id, 'cantidad' => 1]);

        return [$user, $variant];
    }

    private function shipping(): array
    {
        return ['checkout_token' => (string) Str::uuid(), 'nombre_completo' => 'Comprador', 'telefono' => '3001234567',
            'direccion' => 'Cra 7', 'ciudad' => 'Ibagué', 'departamento' => 'Tolima'];
    }

    private function preference(): array
    {
        return ['id' => 'PREF-TEST', 'sandbox_init_point' => 'https://sandbox.mercadopago.com.co/checkout/v1/redirect?pref_id=PREF-TEST'];
    }

    private function payment(Order $order, string $status = 'approved', string $id = '100', array $extra = []): array
    {
        return $extra + [
            'id' => (int) $id, 'external_reference' => $order->referencia, 'status' => $status,
            'live_mode' => false, 'transaction_amount' => 190000, 'currency_id' => 'COP', 'collector_id' => 72,
            'date_last_updated' => now()->toIso8601String(), 'date_approved' => $status === 'approved' ? now()->toIso8601String() : null,
            'payment_method_id' => 'visa', 'payment_type_id' => 'credit_card',
            'card' => ['last_four_digits' => '1234'],
        ];
    }

    private function notification(Order $order, string $id = '100', ?string $signature = null)
    {
        $ts = (string) now()->timestamp;
        $requestId = 'prueba-webhook';
        $signature ??= hash_hmac('sha256', "id:{$id};request-id:{$requestId};ts:{$ts};", 'firma-simulada');

        return $this->postJson('/webhooks/mercadopago?data.id='.$id.'&type=payment', [
            'type' => 'payment', 'data' => ['id' => '999'], 'external_reference' => $order->referencia,
        ], ['x-signature' => "ts={$ts},v1={$signature}", 'x-request-id' => $requestId]);
    }
}
