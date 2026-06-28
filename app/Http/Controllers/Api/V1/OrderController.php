<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\Response;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Orders\OrderIndexRequest;
use App\Http\Requests\Api\V1\Orders\OrderStoreRequest;
use App\Http\Requests\Api\V1\Orders\OrderUpdateRequest;
use App\Http\Resources\Api\V1\Orders\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(OrderIndexRequest $request)
    {
        $orders = $this->orderService->paginate($request->validated());

        return Response::success('Orders retrieved successfully.', OrderResource::collection($orders));
    }

    public function store(OrderStoreRequest $request)
    {
        $order = $this->orderService->create($request->validated(), (int) $request->user()->getKey());

        return Response::success('Order created successfully.', new OrderResource($order), 201);
    }

    public function show(Order $order)
    {
        return Response::success('Order retrieved successfully.', new OrderResource($this->orderService->find($order)));
    }

    public function update(OrderUpdateRequest $request, Order $order)
    {
        $updated = $this->orderService->update($order, $request->validated());

        return Response::success('Order updated successfully.', new OrderResource($updated));
    }

    public function destroy(Order $order)
    {
        try {
            $this->orderService->delete($order);
        } catch (Throwable $throwable) {
            return Response::error($throwable->getMessage(), 409);
        }

        return response()->noContent();
    }
}
