<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Order;
use App\Services\ActivityLogService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with(['items'])
            ->withCount('items')
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 10));

        return $this->paginated(OrderResource::collection($orders), 'My orders history.');
    }

    public function show(Order $order, Request $request): JsonResponse
    {
        // IDOR Check: Customer can ONLY access their own order
        if ($order->user_id !== $request->user()->id) {
            return $this->forbidden('Access denied. You can only view your own orders.');
        }

        $order->load(['items', 'discount']);

        return $this->success(new OrderResource($order), 'Order details.');
    }

    public function cancel(Order $order, Request $request): JsonResponse
    {
        // IDOR Check
        if ($order->user_id !== $request->user()->id) {
            return $this->forbidden('Access denied.');
        }

        try {
            $updatedOrder = $this->orderService->cancelOrder($order, $request->user()->id);

            ActivityLogService::log(
                'Customer cancelled order',
                'Order',
                $order->id,
                Order::class,
                "Customer cancelled order #{$order->id}. Stock restored."
            );

            return $this->success(new OrderResource($updatedOrder), 'Your order has been cancelled.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
