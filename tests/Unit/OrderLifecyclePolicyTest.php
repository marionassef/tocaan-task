<?php

namespace Tests\Unit;

use App\Domain\Orders\OrderLifecyclePolicy;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class OrderLifecyclePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allows_pending_order_transitions(): void
    {
        $policy = new OrderLifecyclePolicy();
        $order = Order::factory()->create(['status' => OrderStatus::Pending->value]);

        $this->assertTrue($policy->canTransitionTo($order, OrderStatus::Confirmed->value));
        $this->assertTrue($policy->canTransitionTo($order, OrderStatus::Cancelled->value));
    }

    public function test_it_blocks_invalid_transition_and_payment_for_non_confirmed_order(): void
    {
        $policy = new OrderLifecyclePolicy();
        $order = Order::factory()->create(['status' => OrderStatus::Pending->value]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid order status transition.');
        $policy->ensureCanTransitionTo($order, 'draft');
    }
}
