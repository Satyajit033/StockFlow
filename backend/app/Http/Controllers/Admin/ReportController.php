<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use ApiResponseTrait;

    /**
     * Sales Report by Date Range.
     * Shows: Date, Orders Count, Gross Sales, Discount, Net Sales.
     */
    public function sales(Request $request): JsonResponse
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->get('date_to', now()->toDateString());

        $dailyReport = Order::select([
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(subtotal) as gross_sales'),
                DB::raw('SUM(discount_amount) as total_discount'),
                DB::raw('SUM(grand_total) as net_sales'),
            ])
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date', 'desc')
            ->get();

        $summary = [
            'total_orders'   => $dailyReport->sum('total_orders'),
            'gross_sales'    => (float) $dailyReport->sum('gross_sales'),
            'total_discount' => (float) $dailyReport->sum('total_discount'),
            'net_sales'      => (float) $dailyReport->sum('net_sales'),
            'date_from'      => $dateFrom,
            'date_to'        => $dateTo,
        ];

        return $this->success([
            'summary' => $summary,
            'daily'   => $dailyReport,
        ], 'Sales report generated.');
    }

    /**
     * Inventory Report.
     * Shows: Product, Current Stock, Stock In, Stock Out, Adjustments, Stock Status.
     */
    public function inventory(Request $request): JsonResponse
    {
        $products = Product::with(['category', 'inventory'])
            ->select('products.*')
            ->get()
            ->map(function ($product) {
                return [
                    'id'                  => $product->id,
                    'name'                => $product->name,
                    'sku'                 => $product->sku,
                    'category_name'       => $product->category?->name,
                    'current_stock'       => $product->inventory?->quantity ?? 0,
                    'low_stock_threshold' => $product->low_stock_threshold,
                    'stock_status'        => $product->stock_status,
                    'selling_price'       => (float) $product->selling_price,
                    'cost_price'          => (float) $product->cost_price,
                    'stock_value'         => round(($product->inventory?->quantity ?? 0) * $product->cost_price, 2),
                ];
            });

        $summary = [
            'total_products'    => $products->count(),
            'total_stock_units' => $products->sum('current_stock'),
            'total_stock_value' => (float) $products->sum('stock_value'),
            'low_stock_count'   => $products->where('stock_status', 'low_stock')->count(),
            'out_of_stock_count'=> $products->where('stock_status', 'out_of_stock')->count(),
        ];

        return $this->success([
            'summary'  => $summary,
            'products' => $products,
        ], 'Inventory report generated.');
    }

    /**
     * Product Performance Report.
     * Shows: Product, Units Sold, Revenue generated.
     */
    public function products(Request $request): JsonResponse
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->get('date_to', now()->toDateString());

        $report = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->select([
                'order_items.product_id',
                'order_items.product_name',
                'order_items.product_sku',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(order_items.subtotal) as total_revenue'),
            ])
            ->where('orders.order_status', '!=', 'cancelled')
            ->whereDate('orders.created_at', '>=', $dateFrom)
            ->whereDate('orders.created_at', '<=', $dateTo)
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.product_sku')
            ->orderBy('units_sold', 'desc')
            ->get();

        return $this->success([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'products'  => $report,
        ], 'Product performance report generated.');
    }

    /**
     * Customer Report.
     * Shows: Customer, Order count, Total spent, Average order value.
     */
    public function customers(Request $request): JsonResponse
    {
        $customers = User::where('role', 'customer')
            ->withCount(['orders' => function ($q) {
                $q->where('order_status', '!=', 'cancelled');
            }])
            ->withSum(['orders as total_spent' => function ($q) {
                $q->where('order_status', '!=', 'cancelled');
            }], 'grand_total')
            ->get()
            ->map(function ($user) {
                $orderCount = $user->orders_count ?? 0;
                $totalSpent = (float) ($user->total_spent ?? 0);
                $aov = $orderCount > 0 ? round($totalSpent / $orderCount, 2) : 0;

                return [
                    'id'                  => $user->id,
                    'name'                => $user->name,
                    'email'               => $user->email,
                    'phone'               => $user->phone,
                    'is_active'           => $user->is_active,
                    'order_count'         => $orderCount,
                    'total_spent'         => $totalSpent,
                    'average_order_value' => $aov,
                    'registered_at'       => $user->created_at?->toISOString(),
                ];
            })
            ->sortByDesc('total_spent')
            ->values();

        return $this->success($customers, 'Customer report generated.');
    }
}
