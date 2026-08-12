<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ActivityLogService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'inventory', 'primaryImage']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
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

        $products = $query->orderBy('id', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(ProductResource::collection($products), 'Products retrieved.');
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $initialStock = $validated['initial_stock'] ?? 0;
        unset($validated['initial_stock']);

        $product = DB::transaction(function () use ($validated, $initialStock, $request) {
            $product = Product::create($validated);

            // Perform initial stock-in if provided
            if ($initialStock > 0) {
                $this->inventoryService->stockIn(
                    $product,
                    $initialStock,
                    'INITIAL_STOCK',
                    'Initial stock on product creation',
                    $request->user()->id
                );
            }

            return $product;
        });

        $product->load(['category', 'inventory', 'primaryImage']);

        ActivityLogService::log(
            'Created product',
            'Product',
            $product->id,
            Product::class,
            "Product \"{$product->name}\" (SKU: {$product->sku}) created."
        );

        return $this->created(new ProductResource($product), 'Product created successfully.');
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'inventory', 'images', 'primaryImage']);
        return $this->success(new ProductResource($product), 'Product details.');
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();
        unset($validated['initial_stock']);

        $product->update($validated);
        $product->load(['category', 'inventory', 'primaryImage']);

        ActivityLogService::log(
            'Updated product',
            'Product',
            $product->id,
            Product::class,
            "Product \"{$product->name}\" updated."
        );

        return $this->success(new ProductResource($product), 'Product updated successfully.');
    }

    public function destroy(Product $product): JsonResponse
    {
        $name = $product->name;
        $product->delete();

        ActivityLogService::log(
            'Soft-deleted product',
            'Product',
            $product->id,
            Product::class,
            "Product \"{$name}\" soft-deleted."
        );

        return $this->success(null, 'Product soft-deleted successfully.');
    }

    public function toggleStatus(Product $product): JsonResponse
    {
        $product->update(['is_active' => !$product->is_active]);
        $status = $product->is_active ? 'activated' : 'deactivated';

        ActivityLogService::log(
            'Toggled product status',
            'Product',
            $product->id,
            Product::class,
            "Product \"{$product->name}\" {$status}."
        );

        return $this->success(new ProductResource($product), "Product {$status} successfully.");
    }

    /**
     * Upload images for a product.
     * POST /api/admin/products/{product}/images
     * Accepts multipart/form-data with images[] file array.
     */
    public function uploadImages(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'images'   => 'required|array|min:1|max:5',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $hasPrimary = $product->primaryImage()->exists();
        $sortStart  = $product->images()->max('sort_order') ?? 0;

        $uploaded = [];
        foreach ($request->file('images') as $index => $file) {
            $path  = $file->store('products', 'public');
            $image = ProductImage::create([
                'product_id' => $product->id,
                'path'       => $path,
                'is_primary' => !$hasPrimary && $index === 0, // first upload becomes primary if none exists
                'sort_order' => $sortStart + $index + 1,
            ]);
            $hasPrimary = true;
            $uploaded[] = [
                'id'         => $image->id,
                'url'        => $image->url,
                'is_primary' => $image->is_primary,
                'sort_order' => $image->sort_order,
            ];
        }

        $product->load(['primaryImage']);
        ActivityLogService::log('Uploaded product images', 'Product', $product->id, Product::class, count($uploaded) . " image(s) uploaded for \"{$product->name}\".");

        return $this->success([
            'uploaded'          => $uploaded,
            'primary_image_url' => $product->primary_image_url,
        ], count($uploaded) . ' image(s) uploaded successfully.');
    }

    /**
     * Delete a specific product image.
     * DELETE /api/admin/products/{product}/images/{image}
     */
    public function deleteImage(Product $product, ProductImage $image): JsonResponse
    {
        if ($image->product_id !== $product->id) {
            return $this->error('Image does not belong to this product.', 403);
        }

        $wasPrimary = $image->is_primary;
        Storage::disk('public')->delete($image->path);
        $image->delete();

        // If we deleted the primary image, assign primary to the next available image
        if ($wasPrimary) {
            $next = $product->images()->orderBy('sort_order')->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        $product->load(['primaryImage']);
        return $this->success([
            'primary_image_url' => $product->primary_image_url,
        ], 'Image deleted successfully.');
    }
}
