<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountRequest;
use App\Http\Resources\DiscountResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Discount;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscountController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = Discount::with(['products', 'categories']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $discounts = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(DiscountResource::collection($discounts), 'Discounts retrieved.');
    }

    public function store(DiscountRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $productIds = $validated['product_ids'] ?? [];
        $categoryIds = $validated['category_ids'] ?? [];
        unset($validated['product_ids'], $validated['category_ids']);

        $discount = Discount::create($validated);

        if (!empty($productIds)) {
            $discount->products()->sync($productIds);
        }

        if (!empty($categoryIds)) {
            $discount->categories()->sync($categoryIds);
        }

        $discount->load(['products', 'categories']);

        ActivityLogService::log(
            'Created discount',
            'Discount',
            $discount->id,
            Discount::class,
            "Created discount \"{$discount->name}\" (Code: {$discount->code})."
        );

        return $this->created(new DiscountResource($discount), 'Discount created successfully.');
    }

    public function show(Discount $discount): JsonResponse
    {
        $discount->load(['products', 'categories']);
        return $this->success(new DiscountResource($discount), 'Discount details.');
    }

    public function update(DiscountRequest $request, Discount $discount): JsonResponse
    {
        $validated = $request->validated();
        $productIds = $validated['product_ids'] ?? null;
        $categoryIds = $validated['category_ids'] ?? null;
        unset($validated['product_ids'], $validated['category_ids']);

        $discount->update($validated);

        if ($productIds !== null) {
            $discount->products()->sync($productIds);
        }

        if ($categoryIds !== null) {
            $discount->categories()->sync($categoryIds);
        }

        $discount->load(['products', 'categories']);

        ActivityLogService::log(
            'Updated discount',
            'Discount',
            $discount->id,
            Discount::class,
            "Updated discount \"{$discount->name}\"."
        );

        return $this->success(new DiscountResource($discount), 'Discount updated successfully.');
    }

    public function destroy(Discount $discount): JsonResponse
    {
        $name = $discount->name;
        $discount->delete();

        ActivityLogService::log(
            'Deleted discount',
            'Discount',
            $discount->id,
            Discount::class,
            "Deleted discount \"{$name}\"."
        );

        return $this->success(null, 'Discount deleted successfully.');
    }

    public function toggleStatus(Discount $discount): JsonResponse
    {
        $discount->update(['is_active' => !$discount->is_active]);
        $status = $discount->is_active ? 'activated' : 'deactivated';

        ActivityLogService::log(
            'Toggled discount status',
            'Discount',
            $discount->id,
            Discount::class,
            "Discount \"{$discount->name}\" {$status}."
        );

        return $this->success(new DiscountResource($discount), "Discount {$status} successfully.");
    }
}
