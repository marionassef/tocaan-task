<?php

namespace App\Services\Payments;

use App\Domain\Orders\OrderLifecyclePolicy;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Caching\ResponseCacheInvalidator;
use App\Support\Responses\ResponseCacheKeys;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly ResponseCacheInvalidator $cacheInvalidator,
        private readonly OrderLifecyclePolicy $lifecyclePolicy,
    ) {
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $cacheKey = ResponseCacheKeys::paymentsIndex($filters);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($filters): LengthAwarePaginator {
            return Payment::query()->with('order')->latest()->paginate((int) ($filters['per_page'] ?? 15));
        });
    }

    public function paginateForOrder(Order $order, array $filters = []): LengthAwarePaginator
    {
        $cacheKey = ResponseCacheKeys::paymentsByOrder((int) $order->getKey(), $filters);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($order, $filters): LengthAwarePaginator {
            return $order->payments()->latest()->paginate((int) ($filters['per_page'] ?? 15));
        });
    }

    public function process(Order $order, array $payload): Payment
    {
        $this->lifecyclePolicy->ensureCanProcessPayment($order);

        $payloadFingerprint = $this->fingerprintPayload($order, $payload);
        $idempotencyKey = (string) ($payload['idempotency_key'] ?? $payloadFingerprint);

        $existingPayment = $order->payments()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingPayment !== null) {
            Log::info('Payment request replayed, returning existing payment.', [
                'order_id' => (int) $order->getKey(),
                'payment_id' => (int) $existingPayment->getKey(),
                'idempotency_key' => $idempotencyKey,
            ]);

            return $existingPayment->load('order');
        }

        try {
            $payment = DB::transaction(function () use ($order, $payload, $idempotencyKey): Payment {
                $method = $payload['payment_method'] ?? config('payment-gateways.default');
                $gateway = $this->gatewayManager->driver($method);

                $payment = $order->payments()->create([
                    'payment_status' => PaymentStatus::Pending->value,
                    'payment_method' => $method,
                    'gateway' => $method,
                    'amount' => $order->total_amount,
                    'metadata' => $payload['metadata'] ?? [],
                    'idempotency_key' => $idempotencyKey,
                ]);

                Log::info('Processing payment.', [
                    'order_id' => (int) $order->getKey(),
                    'payment_id' => (int) $payment->getKey(),
                    'gateway' => $method,
                    'idempotency_key' => $idempotencyKey,
                ]);

                $result = $gateway->process($order->fresh(['items']), $payload);

                $payment->forceFill([
                    'payment_status' => $result->status,
                    'transaction_reference' => $result->transactionReference,
                    'metadata' => array_merge($payment->metadata ?? [], $result->metadata, ['message' => $result->message]),
                ])->save();

                Log::info('Payment processed.', [
                    'order_id' => (int) $order->getKey(),
                    'payment_id' => (int) $payment->getKey(),
                    'payment_status' => $payment->payment_status->value,
                    'gateway' => $method,
                    'idempotency_key' => $idempotencyKey,
                ]);

                if (! $result->successful) {
                    Log::warning('Payment gateway reported a failure.', [
                        'order_id' => (int) $order->getKey(),
                        'payment_id' => (int) $payment->getKey(),
                        'gateway' => $method,
                        'message' => $result->message,
                        'idempotency_key' => $idempotencyKey,
                    ]);
                }

                return $payment->fresh(['order']);
            });
        } catch (QueryException $exception) {
            $existingPayment = $order->payments()->where('idempotency_key', $idempotencyKey)->first();

            if ($existingPayment !== null) {
                Log::info('Payment request raced with an existing idempotent request, returning existing payment.', [
                    'order_id' => (int) $order->getKey(),
                    'payment_id' => (int) $existingPayment->getKey(),
                    'idempotency_key' => $idempotencyKey,
                ]);

                return $existingPayment->load('order');
            }

            Log::error('Payment processing failed with a database error.', [
                'order_id' => (int) $order->getKey(),
                'idempotency_key' => $idempotencyKey,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        } catch (Throwable $throwable) {
            Log::error('Payment processing failed.', [
                'order_id' => (int) $order->getKey(),
                'idempotency_key' => $idempotencyKey,
                'exception' => $throwable::class,
                'message' => $throwable->getMessage(),
            ]);

            throw $throwable;
        }

        $this->cacheInvalidator->invalidateAfterPayment($order);

        return $payment;
    }

    private function fingerprintPayload(Order $order, array $payload): string
    {
        $normalized = Arr::except($payload, ['idempotency_key']);
        $normalized = $this->sortRecursive($normalized);

        return sha1(json_encode([
            'order_id' => (int) $order->getKey(),
            'order_total' => (string) $order->total_amount,
            'payload' => $normalized,
        ], JSON_THROW_ON_ERROR));
    }

    private function sortRecursive(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $value[$key] = $this->sortRecursive($item);
        }

        return $value;
    }
}
