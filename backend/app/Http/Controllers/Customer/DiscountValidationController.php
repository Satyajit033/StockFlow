<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Services\DiscountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscountValidationController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly DiscountService $discountService
    ) {}

    public function validate(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $cart = $request->user()->cart()->with('items.product')->first();

        if (!$cart || $cart->items->isEmpty()) {
            return $this->error('Your cart is empty.', 400);
        }

        $items = $cart->items->map(function ($item) {
            return [
                'product'  => $item->product,
                'quantity' => $item->quantity,
            ];
        })->toArray();

        $subtotal = $cart->subtotal;

        try {
            $result = $this->discountService->validate($request->code, $subtotal, $items);

            $discount = $result['discount'];
            $discountAmount = $result['discount_amount'];
            $newTotal = max(0, $subtotal - $discountAmount);

            return $this->success([
                'code'            => $discount->code,
                'name'            => $discount->name,
                'type'            => $discount->type,
                'value'           => (float) $discount->value,
                'discount_amount' => $discountAmount,
                'subtotal'        => round($subtotal, 2),
                'new_total'       => round($newTotal, 2),
            ], 'Coupon code applied successfully!');

        } catch (\DomainException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
