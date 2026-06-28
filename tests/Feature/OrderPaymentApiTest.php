<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_user_can_register_and_login_via_jwt(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.email', 'test@example.com')
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'token', 'token_type']]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonPath('data.user.email', 'test@example.com')
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'token', 'token_type']]);
    }

    public function test_authenticated_user_can_create_update_and_list_orders(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $create = $this->postJson('/api/v1/orders', [
            'customer_name' => 'Alice Buyer',
            'customer_email' => 'alice@example.com',
            'status' => 'pending',
            'items' => [
                ['product_name' => 'Keyboard', 'quantity' => 2, 'price' => 50],
                ['product_name' => 'Mouse', 'quantity' => 1, 'price' => 25],
            ],
        ], $this->authHeaders($token));

        $create->assertCreated()
            ->assertJsonPath('data.total_amount', '125.00')
            ->assertJsonCount(2, 'data.items');

        $orderId = $create->json('data.id');

        $update = $this->putJson('/api/v1/orders/'.$orderId, [
            'status' => 'confirmed',
            'items' => [
                ['product_name' => 'Keyboard', 'quantity' => 1, 'price' => 50],
                ['product_name' => 'Mouse', 'quantity' => 1, 'price' => 25],
            ],
        ], $this->authHeaders($token));

        $update->assertOk()->assertJsonPath('data.status', 'confirmed');

        $list = $this->getJson('/api/v1/orders', $this->authHeaders($token));

        $list->assertOk()->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => OrderStatus::Confirmed->value,
        ]);
    }

    public function test_payment_can_only_be_processed_for_confirmed_orders(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Pending Buyer',
            'customer_email' => 'pending@example.com',
            'status' => OrderStatus::Pending->value,
            'total_amount' => 100,
        ]);

        $response = $this->postJson('/api/v1/orders/'.$order->id.'/payments', [
            'payment_method' => 'credit_card',
        ], $this->authHeaders($token));

        $response->assertUnprocessable()
            ->assertJsonPath('status', 'error');
    }

    public function test_confirmed_order_can_process_payment_and_prevents_delete(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Confirmed Buyer',
            'customer_email' => 'confirmed@example.com',
            'status' => OrderStatus::Confirmed->value,
            'total_amount' => 200,
        ]);

        $order->items()->create([
            'product_name' => 'Monitor',
            'quantity' => 1,
            'price' => 200,
            'line_total' => 200,
        ]);

        $payment = $this->postJson('/api/v1/orders/'.$order->id.'/payments', [
            'payment_method' => 'paypal',
            'payer_email' => 'payer@example.com',
        ], $this->authHeaders($token));

        $payment->assertCreated()
            ->assertJsonPath('data.payment_status', 'successful')
            ->assertJsonPath('data.payment_method', 'paypal');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_status' => 'successful',
        ]);

        $delete = $this->deleteJson('/api/v1/orders/'.$order->id, [], $this->authHeaders($token));

        $delete->assertConflict()->assertJsonPath('status', 'error');
    }
}
