<?php

namespace App\Contracts;

use App\Models\Order;
use App\ValueObjects\PaymentResult;

interface PaymentGateway
{
    public function supports(string $method): bool;

    public function process(Order $order, array $payload = []): PaymentResult;
}
