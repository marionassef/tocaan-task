<?php

namespace Tests\Unit;

use App\Domain\Orders\OrderLifecyclePolicy;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Caching\ResponseCacheInvalidator;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use App\ValueObjects\PaymentResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;
use App\Contracts\PaymentGateway;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_and_returns_a_failed_payment_result(): void
    {
        $service = new PaymentService(
            new class extends PaymentGatewayManager {
                public function driver(?string $method = null): PaymentGateway
                {
                    return new class implements PaymentGateway {
                        public function supports(string $method): bool
                        {
                            return true;
                        }

                        public function process(Order $order, array $payload = []): PaymentResult
                        {
                            return new PaymentResult(
                                successful: false,
                                status: 'failed',
                                metadata: ['gateway' => 'fake'],
                                message: 'forced failure',
                            );
                        }
                    };
                }
            },
            app(ResponseCacheInvalidator::class),
            app(OrderLifecyclePolicy::class),
        );

        $order = Order::factory()->create(['status' => OrderStatus::Confirmed->value]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $payment = $service->process($order, ['idempotency_key' => 'failed-123']);

        $this->assertSame('failed', $payment->payment_status->value);
        $this->assertSame('failed-123', $payment->idempotency_key);
    }

    public function test_it_rethrows_gateway_exceptions(): void
    {
        $service = new PaymentService(
            new class extends PaymentGatewayManager {
                public function driver(?string $method = null): PaymentGateway
                {
                    return new class implements PaymentGateway {
                        public function supports(string $method): bool
                        {
                            return true;
                        }

                        public function process(Order $order, array $payload = []): PaymentResult
                        {
                            throw new RuntimeException('gateway exploded');
                        }
                    };
                }
            },
            app(ResponseCacheInvalidator::class),
            app(OrderLifecyclePolicy::class),
        );

        $order = Order::factory()->create(['status' => OrderStatus::Confirmed->value]);

        $order->items()->create([
            'product_name' => 'Keyboard',
            'quantity' => 1,
            'price' => 100,
            'line_total' => 100,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('gateway exploded');

        $service->process($order, ['idempotency_key' => 'explode-123']);
    }
}
