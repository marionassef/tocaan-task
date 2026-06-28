<?php

namespace App\Support\Responses;

use Illuminate\Support\Facades\Cache;

class ResponseCacheKeys
{
    private const CACHE_NAMESPACE = 'tocaan-task:v2';
    private const PREFIX = self::CACHE_NAMESPACE.':cache:';
    public const VERSION_PREFIX = self::CACHE_NAMESPACE.':cache-version:';

    public static function ordersIndex(array $filters): string
    {
        return self::key('orders:index:v'.self::version(self::ordersIndexVersionKey()), $filters);
    }

    public static function ordersShow(int $orderId): string
    {
        return self::key('orders:show:'.$orderId.':v'.self::version(self::orderShowVersionKey($orderId)));
    }

    public static function paymentsIndex(array $filters): string
    {
        return self::key('payments:index:v'.self::version(self::paymentsIndexVersionKey()), $filters);
    }

    public static function paymentsByOrder(int $orderId, array $filters): string
    {
        return self::key('payments:order:'.$orderId.':v'.self::version(self::paymentsByOrderVersionKey($orderId)), $filters);
    }

    public static function bumpOrdersIndexVersion(): int
    {
        return self::bumpVersion(self::ordersIndexVersionKey());
    }

    public static function bumpOrderVersion(int $orderId): int
    {
        return self::bumpVersion(self::orderShowVersionKey($orderId));
    }

    public static function bumpPaymentsIndexVersion(): int
    {
        return self::bumpVersion(self::paymentsIndexVersionKey());
    }

    public static function bumpPaymentsByOrderVersion(int $orderId): int
    {
        return self::bumpVersion(self::paymentsByOrderVersionKey($orderId));
    }

    public static function ordersIndexVersionKey(): string
    {
        return self::VERSION_PREFIX.'orders:index';
    }

    public static function orderShowVersionKey(int $orderId): string
    {
        return self::VERSION_PREFIX.'orders:show:'.$orderId;
    }

    public static function paymentsIndexVersionKey(): string
    {
        return self::VERSION_PREFIX.'payments:index';
    }

    public static function paymentsByOrderVersionKey(int $orderId): string
    {
        return self::VERSION_PREFIX.'payments:order:'.$orderId;
    }

    private static function key(string $prefix, array $payload = []): string
    {
        return self::PREFIX.md5($prefix.'|'.json_encode($payload));
    }

    private static function version(string $key): int
    {
        $version = Cache::get($key);

        if ($version === null) {
            Cache::forever($key, 1);

            return 1;
        }

        return (int) $version;
    }

    private static function bumpVersion(string $key): int
    {
        $next = self::version($key) + 1;
        Cache::forever($key, $next);

        return $next;
    }
}
