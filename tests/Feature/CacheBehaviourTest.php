<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\JwtService;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheBehaviourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_orders_and_order_show_are_cached_after_reading(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $ordersIndexKey = ResponseCacheKeys::ordersIndex([]);
        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Cache Buyer',
            'customer_email' => 'cache@example.com',
            'status' => OrderStatus::Pending->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $orderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->getJson('/api/v1/orders', $this->authHeaders($token))->assertOk();
        $this->getJson('/api/v1/orders/'.$order->id, $this->authHeaders($token))->assertOk();

        $this->assertTrue(Cache::has($ordersIndexKey));
        $this->assertTrue(Cache::has($orderShowKey));
    }

    public function test_order_mutations_bump_default_and_filtered_order_cache_versions(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $ordersIndexKey = ResponseCacheKeys::ordersIndex([]);
        $filteredOrdersIndexKey = ResponseCacheKeys::ordersIndex([
            'status' => 'pending',
            'per_page' => '1',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Cache Buyer',
            'customer_email' => 'cache@example.com',
            'status' => OrderStatus::Pending->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $orderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->getJson('/api/v1/orders', $this->authHeaders($token))->assertOk();
        $this->getJson('/api/v1/orders?status=pending&per_page=1', $this->authHeaders($token))->assertOk();
        $this->getJson('/api/v1/orders/'.$order->id, $this->authHeaders($token))->assertOk();

        $this->assertTrue(Cache::has($ordersIndexKey));
        $this->assertTrue(Cache::has($filteredOrdersIndexKey));
        $this->assertTrue(Cache::has($orderShowKey));

        $this->putJson('/api/v1/orders/'.$order->id, [
            'status' => 'confirmed',
        ], $this->authHeaders($token))->assertOk();

        $newOrdersIndexKey = ResponseCacheKeys::ordersIndex([]);
        $newFilteredOrdersIndexKey = ResponseCacheKeys::ordersIndex([
            'status' => 'pending',
            'per_page' => '1',
        ]);
        $newOrderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->assertNotSame($ordersIndexKey, $newOrdersIndexKey);
        $this->assertNotSame($filteredOrdersIndexKey, $newFilteredOrdersIndexKey);
        $this->assertNotSame($orderShowKey, $newOrderShowKey);
        $this->assertFalse(Cache::has($newOrdersIndexKey));
        $this->assertFalse(Cache::has($newFilteredOrdersIndexKey));
        $this->assertFalse(Cache::has($newOrderShowKey));
    }

    public function test_order_delete_invalidates_order_cache_version(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Delete Cache Buyer',
            'customer_email' => 'delete-cache@example.com',
            'status' => OrderStatus::Pending->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $orderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->getJson('/api/v1/orders/'.$order->id, $this->authHeaders($token))->assertOk();
        $this->assertTrue(Cache::has($orderShowKey));

        $this->deleteJson('/api/v1/orders/'.$order->id, [], $this->authHeaders($token))->assertNoContent();

        $newOrderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->assertNotSame($orderShowKey, $newOrderShowKey);
        $this->assertFalse(Cache::has($newOrderShowKey));
    }

    public function test_payment_processing_bumps_payment_and_order_cache_versions(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $paymentsIndexKey = ResponseCacheKeys::paymentsIndex([]);
        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Cache Buyer',
            'customer_email' => 'cache@example.com',
            'status' => OrderStatus::Confirmed->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $paymentsByOrderKey = ResponseCacheKeys::paymentsByOrder($order->id, []);
        $orderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->getJson('/api/v1/payments', $this->authHeaders($token))->assertOk();
        $this->getJson('/api/v1/orders/'.$order->id.'/payments', $this->authHeaders($token))->assertOk();
        $this->getJson('/api/v1/orders/'.$order->id, $this->authHeaders($token))->assertOk();

        $this->assertTrue(Cache::has($paymentsIndexKey));
        $this->assertTrue(Cache::has($paymentsByOrderKey));
        $this->assertTrue(Cache::has($orderShowKey));

        $this->postJson('/api/v1/orders/'.$order->id.'/payments', [
            'payment_method' => 'credit_card',
        ], $this->authHeaders($token))->assertCreated();

        $newPaymentsIndexKey = ResponseCacheKeys::paymentsIndex([]);
        $newPaymentsByOrderKey = ResponseCacheKeys::paymentsByOrder($order->id, []);
        $newOrderShowKey = ResponseCacheKeys::ordersShow($order->id);

        $this->assertNotSame($paymentsIndexKey, $newPaymentsIndexKey);
        $this->assertNotSame($paymentsByOrderKey, $newPaymentsByOrderKey);
        $this->assertNotSame($orderShowKey, $newOrderShowKey);
        $this->assertFalse(Cache::has($newPaymentsIndexKey));
        $this->assertFalse(Cache::has($newPaymentsByOrderKey));
        $this->assertFalse(Cache::has($newOrderShowKey));
    }
}
