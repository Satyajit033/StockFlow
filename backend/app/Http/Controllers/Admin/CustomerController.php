<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'customer')
            ->withCount('orders')
            ->withSum('orders as total_spent', 'grand_total');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $customers = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(UserResource::collection($customers), 'Customers retrieved.');
    }

    public function show(User $user): JsonResponse
    {
        if ($user->role !== 'customer') {
            return $this->notFound('Customer not found.');
        }

        $user->loadCount('orders')
             ->loadSum('orders as total_spent', 'grand_total')
             ->load(['orders' => function ($q) {
                 $q->orderBy('created_at', 'desc')->take(10);
             }]);

        return $this->success(new UserResource($user), 'Customer details.');
    }

    public function toggleStatus(User $user): JsonResponse
    {
        if ($user->role !== 'customer') {
            return $this->forbidden('Can only toggle customer account status here.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';

        ActivityLogService::log(
            'Toggled customer status',
            'Customer',
            $user->id,
            User::class,
            "Customer \"{$user->name}\" ({$user->email}) {$status}."
        );

        return $this->success(new UserResource($user), "Customer account {$status} successfully.");
    }
}
