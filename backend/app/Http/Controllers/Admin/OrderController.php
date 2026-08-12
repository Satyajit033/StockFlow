<?php

namespace App\Http\Controllers\Admin;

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
        $query = Order::with(['user', 'discount'])->withCount('items');

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(OrderResource::collection($orders), 'Orders retrieved.');
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['user', 'discount', 'items']);
        return $this->success(new OrderResource($order), 'Order details.');
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'order_status'   => ['required', 'string', 'in:pending,confirmed,processing,shipped,delivered,cancelled'],
            'payment_status' => ['nullable', 'string', 'in:pending,paid,failed,refunded'],
        ]);

        try {
            if ($request->filled('order_status') && $request->order_status !== $order->order_status) {
                if ($request->order_status === 'cancelled') {
                    $order = $this->orderService->cancelOrder($order, $request->user()->id);
                } else {
                    $order = $this->orderService->updateStatus($order, $request->order_status);
                }

                ActivityLogService::log(
                    'Updated order status',
                    'Order',
                    $order->id,
                    Order::class,
                    "Order #{$order->id} status updated to {$request->order_status}."
                );
            }

            if ($request->filled('payment_status') && $request->payment_status !== $order->payment_status) {
                $order->update(['payment_status' => $request->payment_status]);

                ActivityLogService::log(
                    'Updated payment status',
                    'Order',
                    $order->id,
                    Order::class,
                    "Order #{$order->id} payment status updated to {$request->payment_status}."
                );
            }

            $order->load(['user', 'discount', 'items']);
            return $this->success(new OrderResource($order), 'Order status updated successfully.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function cancel(Order $order, Request $request): JsonResponse
    {
        try {
            $updatedOrder = $this->orderService->cancelOrder($order, $request->user()->id);

            ActivityLogService::log(
                'Cancelled order',
                'Order',
                $order->id,
                Order::class,
                "Order #{$order->id} cancelled by admin. Stock restored."
            );

            return $this->success(new OrderResource($updatedOrder), 'Order cancelled and stock restored successfully.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
