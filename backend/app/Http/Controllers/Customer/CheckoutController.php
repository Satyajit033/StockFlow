<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponseTrait;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shipping_name'    => ['required', 'string', 'max:255'],
            'shipping_phone'   => ['required', 'string', 'max:20'],
            'shipping_address' => ['required', 'string'],
            'notes'            => ['nullable', 'string'],
            'coupon_code'      => ['nullable', 'string'],
        ]);

        $shippingData = [
            'name'    => $validated['shipping_name'],
            'phone'   => $validated['shipping_phone'],
            'address' => $validated['shipping_address'],
            'notes'   => $validated['notes'] ?? null,
        ];

        try {
            $order = $this->orderService->createFromCart(
                $request->user(),
                $shippingData,
                $validated['coupon_code'] ?? null
            );

            return $this->created(new OrderResource($order), 'Order placed successfully!');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 400);
        }
    }
}
