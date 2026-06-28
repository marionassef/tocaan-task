<?php

namespace App\Services\Orders;

use App\Domain\Orders\OrderLifecyclePolicy;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Caching\ResponseCacheInvalidator;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly ResponseCacheInvalidator $cacheInvalidator,
        private readonly OrderLifecyclePolicy $lifecyclePolicy,
    ) {
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $cacheKey = ResponseCacheKeys::ordersIndex($filters);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($filters): LengthAwarePaginator {
            return Order::query()
                ->with(['items', 'payments'])
                ->when(($filters['status'] ?? null) !== null, function ($query) use ($filters): void {
                    $status = (string) $filters['status'];

                    if (in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
                        $query->where('status', $status);
                    }
                })
                ->latest()
                ->paginate((int) ($filters['per_page'] ?? 15));
        });
    }

    public function find(Order $order): Order
    {
        return Cache::remember(ResponseCacheKeys::ordersShow((int) $order->getKey()), now()->addMinutes(5), function () use ($order): Order {
            return $order->load(['items', 'payments']);
        });
    }

    public function create(array $data, int $userId): Order
    {
        $order = DB::transaction(function () use ($data, $userId): Order {
            $items = Arr::get($data, 'items', []);
            $order = Order::create([
                'user_id' => $userId,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'status' => $data['status'] ?? OrderStatus::Pending->value,
                'total_amount' => 0,
            ]);

            $this->syncItems($order, $items);

            return $order->fresh(['items', 'payments']);
        });

        $this->cacheInvalidator->forgetOrderCaches($order);

        return $order;
    }

    public function update(Order $order, array $data): Order
    {
        $updated = DB::transaction(function () use ($order, $data): Order {
            if (array_key_exists('status', $data)) {
                $this->lifecyclePolicy->ensureCanTransitionTo($order, (string) $data['status']);
            }

            $order->fill([
                'customer_name' => $data['customer_name'] ?? $order->customer_name,
                'customer_email' => $data['customer_email'] ?? $order->customer_email,
                'status' => $data['status'] ?? $order->status->value,
            ]);
            $order->save();

            if (array_key_exists('items', $data)) {
                $this->syncItems($order, $data['items'] ?? []);
            }

            return $order->fresh(['items', 'payments']);
        });

        $this->cacheInvalidator->forgetOrderCaches($updated);

        return $updated;
    }

    public function delete(Order $order): void
    {
        $this->lifecyclePolicy->ensureCanDelete($order);

        $orderId = (int) $order->getKey();
        $order->delete();
        $this->cacheInvalidator->forgetOrderCachesById($orderId);
    }

    private function syncItems(Order $order, array $items): void
    {
        if ($items === []) {
            throw new RuntimeException('An order must contain at least one item.');
        }

        $order->items()->delete();

        $total = 0;

        foreach ($items as $item) {
            $lineTotal = (float) $item['quantity'] * (float) $item['price'];
            $total += $lineTotal;

            $order->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'line_total' => $lineTotal,
            ]);
        }

        $order->forceFill(['total_amount' => $total])->save();
    }
}
