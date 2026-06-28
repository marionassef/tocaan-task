<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_status' => PaymentStatus::Pending->value,
            'payment_method' => 'credit_card',
            'gateway' => 'credit_card',
            'transaction_reference' => fake()->bothify('TXN-########'),
            'idempotency_key' => fake()->uuid(),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'metadata' => [],
        ];
    }
}
