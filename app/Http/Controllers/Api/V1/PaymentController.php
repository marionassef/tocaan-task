<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Response;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Payments\PaymentIndexRequest;
use App\Http\Requests\Api\V1\Payments\ProcessPaymentRequest;
use App\Http\Resources\Api\V1\Orders\PaymentResource;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    public function index(PaymentIndexRequest $request)
    {
        $payments = $this->paymentService->paginate($request->validated());

        return Response::success('Payments retrieved successfully.', PaymentResource::collection($payments));
    }

    public function indexForOrder(Order $order, PaymentIndexRequest $request)
    {
        $payments = $this->paymentService->paginateForOrder($order, $request->validated());

        return Response::success('Order payments retrieved successfully.', PaymentResource::collection($payments));
    }

    public function store(ProcessPaymentRequest $request, Order $order)
    {
        try {
            $payment = $this->paymentService->process($order->loadMissing(['items', 'payments']), $request->validated());
        } catch (Throwable $throwable) {
            return Response::error($throwable->getMessage(), 422);
        }

        return Response::success('Payment processed successfully.', new PaymentResource($payment), 201);
    }
}
