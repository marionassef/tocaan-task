<?php

namespace App\Services\Caching;

use App\Models\Order;
use App\Support\Responses\ResponseCacheKeys;

class ResponseCacheInvalidator
{
    public function forgetOrderListCaches(): void
    {
        ResponseCacheKeys::bumpOrdersIndexVersion();
    }

    public function forgetOrderCaches(Order $order): void
    {
        $this->forgetOrderCachesById((int) $order->getKey());
    }

    public function forgetOrderCachesById(int $orderId): void
    {
        ResponseCacheKeys::bumpOrderVersion($orderId);
        ResponseCacheKeys::bumpPaymentsByOrderVersion($orderId);
        $this->forgetOrderListCaches();
    }

    public function forgetPaymentListCaches(): void
    {
        ResponseCacheKeys::bumpPaymentsIndexVersion();
    }

    public function forgetPaymentCachesByOrderId(int $orderId): void
    {
        ResponseCacheKeys::bumpPaymentsByOrderVersion($orderId);
    }

    public function invalidateAfterPayment(Order $order): void
    {
        $orderId = (int) $order->getKey();

        $this->forgetOrderCachesById($orderId);
        $this->forgetPaymentListCaches();
    }
}
