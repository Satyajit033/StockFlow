<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use ApiResponseTrait;

    public function index(): JsonResponse
    {
        $today = now()->toDateString();
        $thisMonth = now()->startOfMonth()->toDateString();

        // Product metrics
        $totalProducts = Product::count();
        $activeProducts = Product::where('is_active', true)->count();
        $lowStockCount = Product::lowStock()->count();
        $outOfStockCount = Product::outOfStock()->count();

        // User metrics
        $totalCustomers = User::where('role', 'customer')->count();

        // Order metrics by status
        $orderCounts = Order::select('order_status', DB::raw('count(*) as total'))
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->toArray();

        $totalOrders = array_sum($orderCounts);

        // Sales metrics
        $todaySales = (float) Order::where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', $today)
            ->sum('grand_total');

        $monthlySales = (float) Order::where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $thisMonth)
            ->sum('grand_total');

        // Recent pending orders for quick action
        $recentPendingOrders = Order::with(['user'])->withCount('items')
            ->where('order_status', 'pending')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Top selling products
        $topSellingProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->select([
                'order_items.product_id',
                'order_items.product_name',
                'order_items.product_sku',
                DB::raw('SUM(order_items.quantity) as total_units_sold'),
                DB::raw('SUM(order_items.subtotal) as total_revenue'),
            ])
            ->where('orders.order_status', '!=', 'cancelled')
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.product_sku')
            ->orderBy('total_units_sold', 'desc')
            ->take(5)
            ->get();

        return $this->success([
            'metrics' => [
                'total_products'    => $totalProducts,
                'active_products'   => $activeProducts,
                'low_stock_count'   => $lowStockCount,
                'out_of_stock_count'=> $outOfStockCount,
                'total_customers'   => $totalCustomers,
                'total_orders'      => $totalOrders,
                'pending_orders'    => $orderCounts['pending'] ?? 0,
                'processing_orders' => $orderCounts['processing'] ?? 0,
                'delivered_orders'  => $orderCounts['delivered'] ?? 0,
                'cancelled_orders'  => $orderCounts['cancelled'] ?? 0,
                'today_sales'       => $todaySales,
                'monthly_sales'     => $monthlySales,
            ],
            'recent_pending_orders' => OrderResource::collection($recentPendingOrders),
            'top_selling_products'  => $topSellingProducts,
        ], 'Admin dashboard summary.');
    }
}
