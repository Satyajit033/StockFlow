<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Product;
use App\Services\ActivityLogService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'inventory']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('stock_status')) {
            switch ($request->stock_status) {
                case 'low_stock':
                    $query->lowStock();
                    break;
                case 'out_of_stock':
                    $query->outOfStock();
                    break;
                case 'in_stock':
                    $query->whereHas('inventory', function ($q) {
                        $q->whereRaw('quantity > products.low_stock_threshold');
                    });
                    break;
            }
        }

        $products = $query->orderBy('name')->paginate($request->get('per_page', 15));

        return $this->paginated(ProductResource::collection($products), 'Staff inventory list.');
    }

    public function stockIn(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity'   => ['required', 'integer', 'min:1'],
            'reference'  => ['nullable', 'string', 'max:255'],
            'note'       => ['nullable', 'string'],
        ]);

        $product = Product::findOrFail($request->product_id);

        try {
            $inventory = $this->inventoryService->stockIn(
                $product,
                $request->quantity,
                $request->reference ?? 'STAFF_STOCK_IN',
                $request->note ?? '',
                $request->user()->id
            );

            ActivityLogService::log(
                'Staff Stock In',
                'Inventory',
                $product->id,
                Product::class,
                "Staff added {$request->quantity} units to \"{$product->name}\". New stock: {$inventory->quantity}."
            );

            return $this->success([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'quantity'     => $inventory->quantity,
                'stock_status' => $inventory->stock_status,
            ], "Stock-in completed. Added {$request->quantity} units.");

        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function lowStock(Request $request): JsonResponse
    {
        $products = Product::with(['category', 'inventory'])
            ->where(function ($q) {
                $q->lowStock()->orWhere->outOfStock();
            })
            ->orderBy('name')
            ->paginate($request->get('per_page', 20));

        return $this->paginated(ProductResource::collection($products), 'Low and out of stock products.');
    }
}
