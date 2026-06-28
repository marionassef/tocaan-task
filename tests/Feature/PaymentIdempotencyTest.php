<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_repeating_the_same_payment_request_returns_the_existing_payment(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Idempotent Buyer',
            'customer_email' => 'idem@example.com',
            'status' => OrderStatus::Confirmed->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $payload = [
            'payment_method' => 'credit_card',
            'idempotency_key' => 'idem-123',
        ];

        $first = $this->postJson('/api/v1/orders/'.$order->id.'/payments', $payload, $this->authHeaders($token))
            ->assertCreated();

        $second = $this->postJson('/api/v1/orders/'.$order->id.'/payments', $payload, $this->authHeaders($token))
            ->assertCreated();

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame('idem-123', $first->json('data.idempotency_key'));
        $this->assertSame(PaymentStatus::Successful->value, $first->json('data.payment_status'));
    }
}
