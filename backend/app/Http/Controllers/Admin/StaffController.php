<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $query = User::where('role', 'staff');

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

        $staff = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        return $this->paginated(UserResource::collection($staff), 'Staff list retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'phone'    => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone'    => $validated['phone'] ?? null,
            'role'     => 'staff', // Enforced staff role
            'is_active'=> true,
        ]);

        ActivityLogService::log(
            'Created staff user',
            'Staff',
            $user->id,
            User::class,
            "Staff user \"{$user->name}\" ({$user->email}) created."
        );

        return $this->created(new UserResource($user), 'Staff account created successfully.');
    }

    public function show(User $user): JsonResponse
    {
        if ($user->role !== 'staff') {
            return $this->notFound('Staff account not found.');
        }

        return $this->success(new UserResource($user), 'Staff user details.');
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($user->role !== 'staff') {
            return $this->forbidden('Can only edit staff accounts.');
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id), 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
            'phone'    => ['nullable', 'string', 'max:20'],
        ]);

        $data = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        ActivityLogService::log(
            'Updated staff user',
            'Staff',
            $user->id,
            User::class,
            "Staff user \"{$user->name}\" updated."
        );

        return $this->success(new UserResource($user), 'Staff account updated successfully.');
    }

    public function toggleStatus(User $user): JsonResponse
    {
        if ($user->role !== 'staff') {
            return $this->forbidden('Can only toggle staff account status.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';

        ActivityLogService::log(
            'Toggled staff status',
            'Staff',
            $user->id,
            User::class,
            "Staff user \"{$user->name}\" {$status}."
        );

        return $this->success(new UserResource($user), "Staff account {$status} successfully.");
    }
}
