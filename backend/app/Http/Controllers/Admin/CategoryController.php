<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Category;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = Category::withCount('products');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $categories = $query->orderBy('name')->paginate($request->get('per_page', 15));

        return $this->paginated($categories, 'Categories retrieved.');
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        ActivityLogService::log(
            'Created category',
            'Category',
            $category->id,
            Category::class,
            "Category \"{$category->name}\" created."
        );

        return $this->created(new CategoryResource($category), 'Category created successfully.');
    }

    public function show(Category $category): JsonResponse
    {
        $category->loadCount('products');
        return $this->success(new CategoryResource($category), 'Category details.');
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        ActivityLogService::log(
            'Updated category',
            'Category',
            $category->id,
            Category::class,
            "Category \"{$category->name}\" updated."
        );

        return $this->success(new CategoryResource($category), 'Category updated successfully.');
    }

    public function destroy(Category $category): JsonResponse
    {
        // Deactivating or soft deleting a category must not hard delete products
        $name = $category->name;
        $category->delete();

        ActivityLogService::log(
            'Soft-deleted category',
            'Category',
            $category->id,
            Category::class,
            "Category \"{$name}\" soft-deleted."
        );

        return $this->success(null, 'Category deleted successfully.');
    }

    public function toggleStatus(Category $category): JsonResponse
    {
        $category->update(['is_active' => !$category->is_active]);

        $status = $category->is_active ? 'activated' : 'deactivated';

        ActivityLogService::log(
            'Toggled category status',
            'Category',
            $category->id,
            Category::class,
            "Category \"{$category->name}\" {$status}."
        );

        return $this->success(new CategoryResource($category), "Category {$status} successfully.");
    }
}
