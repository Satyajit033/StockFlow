<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Product;
use App\Models\StockMovement;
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

        return $this->paginated(ProductResource::collection($products), 'Inventory retrieved.');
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
                $request->reference ?? 'MANUAL_STOCK_IN',
                $request->note ?? '',
                $request->user()->id
            );

            ActivityLogService::log(
                'Stock In',
                'Inventory',
                $product->id,
                Product::class,
                "Added {$request->quantity} units to \"{$product->name}\". New stock: {$inventory->quantity}."
            );

            return $this->success([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'quantity'     => $inventory->quantity,
                'stock_status' => $inventory->stock_status,
            ], "Successfully added {$request->quantity} units of stock.");

        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function adjust(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity'   => ['required', 'integer', 'not_in:0'],
            'reason'     => ['required', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($request->product_id);

        try {
            $inventory = $this->inventoryService->adjust(
                $product,
                $request->quantity,
                $request->reason,
                $request->user()->id
            );

            $action = $request->quantity > 0 ? 'Adjustment In' : 'Adjustment Out';

            ActivityLogService::log(
                $action,
                'Inventory',
                $product->id,
                Product::class,
                "Adjusted stock for \"{$product->name}\" by {$request->quantity}. Reason: {$request->reason}. New stock: {$inventory->quantity}."
            );

            return $this->success([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'quantity'     => $inventory->quantity,
                'stock_status' => $inventory->stock_status,
            ], 'Stock adjustment recorded successfully.');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function movements(Product $product, Request $request): JsonResponse
    {
        $movements = StockMovement::with('user')
            ->where('product_id', $product->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return $this->paginated(StockMovementResource::collection($movements), 'Product stock movements.');
    }
}
