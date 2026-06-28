<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Services\Payments\PaymentGateways\CreditCardGateway;
use App\Services\Payments\PaymentGateways\PaypalGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function driver(?string $method = null): PaymentGateway
    {
        $method = $method ?: (string) config('payment-gateways.default');

        return match ($method) {
            'credit_card' => app(CreditCardGateway::class),
            'paypal' => app(PaypalGateway::class),
            default => throw new InvalidArgumentException(sprintf('Unsupported payment method [%s].', $method)),
        };
    }
}
