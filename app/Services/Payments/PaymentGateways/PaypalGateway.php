<?php

namespace App\Services\Payments\PaymentGateways;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\ValueObjects\PaymentResult;
use Illuminate\Support\Str;

class PaypalGateway implements PaymentGateway
{
    public function supports(string $method): bool
    {
        return $method === 'paypal';
    }

    public function process(Order $order, array $payload = []): PaymentResult
    {
        if ((bool) ($payload['simulate_failure'] ?? false)) {
            return new PaymentResult(
                successful: false,
                status: 'failed',
                metadata: ['gateway' => 'paypal', 'reason' => 'Simulated failure'],
                message: 'PayPal payment failed.'
            );
        }

        return new PaymentResult(
            successful: true,
            status: 'successful',
            transactionReference: 'PP-'.Str::upper(Str::random(12)),
            metadata: [
                'gateway' => 'paypal',
                'payer_email' => $payload['payer_email'] ?? $order->customer_email,
                'approved_amount' => (string) $order->total_amount,
            ],
            message: 'PayPal payment processed successfully.',
        );
    }
}
