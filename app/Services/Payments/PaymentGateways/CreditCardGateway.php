<?php

namespace App\Services\Payments\PaymentGateways;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\ValueObjects\PaymentResult;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGateway
{
    public function supports(string $method): bool
    {
        return $method === 'credit_card';
    }

    public function process(Order $order, array $payload = []): PaymentResult
    {
        if ((bool) ($payload['simulate_failure'] ?? false)) {
            return new PaymentResult(
                successful: false,
                status: 'failed',
                metadata: ['gateway' => 'credit_card', 'reason' => 'Simulated failure'],
                message: 'Credit card payment failed.'
            );
        }

        return new PaymentResult(
            successful: true,
            status: 'successful',
            transactionReference: 'CC-'.Str::upper(Str::random(12)),
            metadata: [
                'gateway' => 'credit_card',
                'last4' => $payload['last4'] ?? '4242',
                'approved_amount' => (string) $order->total_amount,
            ],
            message: 'Credit card payment processed successfully.',
        );
    }
}
