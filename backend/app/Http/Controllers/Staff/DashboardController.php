<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use ApiResponseTrait;

    public function index(): JsonResponse
    {
        $today = now()->toDateString();

        $todayOrders = Order::whereDate('created_at', $today)->count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $processingOrders = Order::where('order_status', 'processing')->count();

        $todaySales = (float) Order::where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->sum('grand_total');

        $lowStockCount = Product::lowStock()->count();
        $outOfStockCount = Product::outOfStock()->count();

        $recentPending = Order::with(['user'])->withCount('items')
            ->where('order_status', 'pending')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return $this->success([
            'metrics' => [
                'today_orders'      => $todayOrders,
                'pending_orders'    => $pendingOrders,
                'processing_orders' => $processingOrders,
                'today_sales'       => $todaySales,
                'low_stock_count'   => $lowStockCount,
                'out_of_stock_count'=> $outOfStockCount,
            ],
            'recent_pending_orders' => OrderResource::collection($recentPending),
        ], 'Staff dashboard operational summary.');
    }
}
