<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_manager_resolves_supported_gateways(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $this->assertTrue($manager->driver('credit_card')->supports('credit_card'));
        $this->assertTrue($manager->driver('paypal')->supports('paypal'));
    }

    public function test_gateways_return_success_and_failure_payloads(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Gateway Buyer',
            'customer_email' => 'gateway@example.com',
            'status' => OrderStatus::Confirmed->value,
            'total_amount' => 50,
        ]);

        $creditCard = app(PaymentGatewayManager::class)->driver('credit_card')->process($order, []);
        $this->assertTrue($creditCard->successful);
        $this->assertSame('successful', $creditCard->status);

        $failed = app(PaymentGatewayManager::class)->driver('paypal')->process($order, ['simulate_failure' => true]);
        $this->assertFalse($failed->successful);
        $this->assertSame('failed', $failed->status);
    }
}
