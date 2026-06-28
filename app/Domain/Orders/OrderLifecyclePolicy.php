<?php

namespace App\Domain\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use RuntimeException;

class OrderLifecyclePolicy
{
    public function canProcessPayment(Order $order): bool
    {
        return $order->status === OrderStatus::Confirmed;
    }

    public function canDelete(Order $order): bool
    {
        return ! $order->payments()->exists();
    }

    public function canTransitionTo(Order $order, string $targetStatus): bool
    {
        $current = $order->status->value;

        if ($targetStatus === $current) {
            return true;
        }

        if ($current === OrderStatus::Pending->value && in_array($targetStatus, [OrderStatus::Confirmed->value, OrderStatus::Cancelled->value], true)) {
            return true;
        }

        return false;
    }

    public function ensureCanProcessPayment(Order $order): void
    {
        if (! $this->canProcessPayment($order)) {
            throw new RuntimeException('Payments can only be processed for confirmed orders.');
        }
    }

    public function ensureCanDelete(Order $order): void
    {
        if (! $this->canDelete($order)) {
            throw new RuntimeException('Orders with payments cannot be deleted.');
        }
    }

    public function ensureCanTransitionTo(Order $order, string $targetStatus): void
    {
        if (! $this->canTransitionTo($order, $targetStatus)) {
            throw new RuntimeException('Invalid order status transition.');
        }
    }
}
