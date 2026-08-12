<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    use ApiResponseTrait;

    public function index(): JsonResponse
    {
        $today = now()->toDateString();

        $todayOrders = Order::whereDate('created_at', $today)->count();
        $todaySales = (float) Order::where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->sum('grand_total');

        $lowStockProducts = Product::lowStock()->count();
        $outOfStockProducts = Product::outOfStock()->count();

        return $this->success([
            'today_sales'          => $todaySales,
            'today_orders_count'   => $todayOrders,
            'low_stock_count'      => $lowStockProducts,
            'out_of_stock_count'   => $outOfStockProducts,
        ], 'Staff operational reports.');
    }
}
