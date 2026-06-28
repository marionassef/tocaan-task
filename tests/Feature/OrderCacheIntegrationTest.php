<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\JwtService;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderCacheIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_index_ignores_stale_legacy_cache_rows_and_rebuilds_current_cache(): void
    {
        config(['cache.default' => 'database']);
        Cache::flush();

        $user = User::factory()->create();
        $token = app(JwtService::class)->issueToken($user);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'customer_name' => 'Integration Buyer',
            'customer_email' => 'integration@example.com',
            'status' => OrderStatus::Pending->value,
            'total_amount' => 100,
        ]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $legacyKey = config('cache.prefix').$this->legacyOrdersIndexKey([]);

        DB::table('cache')->insert([
            'key' => $legacyKey,
            'value' => 'O:15:"LegacyPaginator":0:{}',
            'expiration' => now()->addHour()->timestamp,
        ]);

        $this->assertTrue(DB::table('cache')->where('key', $legacyKey)->exists());

        $response = $this->getJson('/api/v1/orders?status=pending&per_page=15', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.id', $order->id);

        $currentKey = ResponseCacheKeys::ordersIndex([
            'status' => 'pending',
            'per_page' => '15',
        ]);

        $this->assertTrue(Cache::has($currentKey));
        $this->assertTrue(DB::table('cache')->where('key', $legacyKey)->exists());
    }

    private function legacyOrdersIndexKey(array $filters): string
    {
        return 'tocaan-task:cache:'.md5('orders:index|'.json_encode($filters));
    }
}
