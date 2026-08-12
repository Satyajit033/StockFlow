<?php

namespace App\Http\Controllers\Staff;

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
        $query = Order::with(['user'])->withCount('items');

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(OrderResource::collection($orders), 'Operational orders list.');
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['user', 'discount', 'items']);
        return $this->success(new OrderResource($order), 'Order details.');
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'order_status' => ['required', 'string', 'in:confirmed,processing,shipped,delivered,cancelled'],
        ]);

        try {
            if ($request->order_status === 'cancelled') {
                $updatedOrder = $this->orderService->cancelOrder($order, $request->user()->id);
            } else {
                $updatedOrder = $this->orderService->updateStatus($order, $request->order_status);
            }

            ActivityLogService::log(
                'Staff updated order status',
                'Order',
                $order->id,
                Order::class,
                "Staff user updated order #{$order->id} to {$request->order_status}."
            );

            $updatedOrder->load(['user', 'discount', 'items']);
            return $this->success(new OrderResource($updatedOrder), 'Order status updated successfully.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function cancel(Order $order, Request $request): JsonResponse
    {
        try {
            $updatedOrder = $this->orderService->cancelOrder($order, $request->user()->id);

            ActivityLogService::log(
                'Staff cancelled order',
                'Order',
                $order->id,
                Order::class,
                "Order #{$order->id} cancelled by staff user. Stock restored."
            );

            return $this->success(new OrderResource($updatedOrder), 'Order cancelled and stock restored.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
