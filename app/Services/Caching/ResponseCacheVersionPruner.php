<?php

namespace App\Services\Caching;

use App\Models\Order;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResponseCacheVersionPruner
{
    public function prune(): int
    {
        if (config('cache.default') !== 'database') {
            return 0;
        }

        $deleted = 0;
        $deleted += $this->pruneMissingOrderVersions(ResponseCacheKeys::orderShowVersionKey(0), 'orders:show:');
        $deleted += $this->pruneMissingOrderVersions(ResponseCacheKeys::paymentsByOrderVersionKey(0), 'payments:order:');

        return $deleted;
    }

    private function pruneMissingOrderVersions(string $sampleKey, string $domainPrefix): int
    {
        $cachePrefix = (string) config('cache.prefix', '');
        $keys = DB::table('cache')
            ->where('key', 'like', $cachePrefix.Str::beforeLast($sampleKey, '0').'%')
            ->pluck('key');

        if ($keys->isEmpty()) {
            return 0;
        }

        $existingIds = Order::query()->pluck('id')->map(static fn ($id) => (string) $id)->all();
        $deleted = 0;

        foreach ($keys as $key) {
            $rawKey = Str::after((string) $key, $cachePrefix);
            $orderId = $this->extractOrderId($rawKey, $domainPrefix);

            if ($orderId === null) {
                continue;
            }

            if (! in_array((string) $orderId, $existingIds, true)) {
                Cache::forget($rawKey);
                $deleted++;
            }
        }

        return $deleted;
    }

    private function extractOrderId(string $key, string $domainPrefix): ?int
    {
        if (! Str::startsWith($key, ResponseCacheKeys::VERSION_PREFIX.$domainPrefix)) {
            return null;
        }

        $suffix = Str::after($key, ResponseCacheKeys::VERSION_PREFIX.$domainPrefix);

        if (! ctype_digit($suffix)) {
            return null;
        }

        return (int) $suffix;
    }
}
