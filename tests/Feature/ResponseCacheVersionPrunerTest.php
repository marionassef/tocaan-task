<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\Caching\ResponseCacheVersionPruner;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ResponseCacheVersionPrunerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_prunes_orphaned_order_scoped_version_keys(): void
    {
        config(['cache.default' => 'database']);
        Cache::flush();

        $order = Order::factory()->create();
        Cache::forever(ResponseCacheKeys::orderShowVersionKey($order->id), 2);
        Cache::forever(ResponseCacheKeys::paymentsByOrderVersionKey($order->id), 3);

        $orphanOrder = Order::factory()->create();
        Cache::forever(ResponseCacheKeys::orderShowVersionKey($orphanOrder->id), 2);
        Cache::forever(ResponseCacheKeys::paymentsByOrderVersionKey($orphanOrder->id), 3);

        $orphanOrder->delete();

        $deleted = app(ResponseCacheVersionPruner::class)->prune();

        $this->assertGreaterThanOrEqual(2, $deleted);
        $this->assertFalse(Cache::has(ResponseCacheKeys::orderShowVersionKey($orphanOrder->id)));
        $this->assertFalse(Cache::has(ResponseCacheKeys::paymentsByOrderVersionKey($orphanOrder->id)));
        $this->assertTrue(Cache::has(ResponseCacheKeys::orderShowVersionKey($order->id)));
    }
}
