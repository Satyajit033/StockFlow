<?php

namespace App\Services;

use App\Models\Discount;

class DiscountService
{
    /**
     * Validate a discount code and calculate the discount amount.
     *
     * @param string $code          The coupon code to validate.
     * @param float  $subtotal      The order subtotal before discount.
     * @param array  $items         Cart items (each with 'product' and 'quantity').
     *
     * @return array{discount: Discount, discount_amount: float}
     *
     * @throws \DomainException When validation fails.
     */
    public function validate(string $code, float $subtotal, array $items = []): array
    {
        $discount = Discount::where('code', $code)->first();

        if (!$discount) {
            throw new \DomainException('Discount code not found.');
        }

        if (!$discount->is_active) {
            throw new \DomainException('This discount is no longer active.');
        }

        $now = now();

        if ($discount->starts_at && $now->lt($discount->starts_at)) {
            throw new \DomainException('This discount is not yet valid.');
        }

        if ($discount->expires_at && $now->gt($discount->expires_at)) {
            throw new \DomainException('This discount has expired.');
        }

        if ($discount->usage_limit !== null && $discount->used_count >= $discount->usage_limit) {
            throw new \DomainException('This discount has reached its usage limit.');
        }

        if ($subtotal < $discount->min_order_amount) {
            throw new \DomainException(
                "Minimum order amount of {$discount->min_order_amount} is required for this discount."
            );
        }

        // Check product/category eligibility if restrictions exist
        $this->checkEligibility($discount, $items);

        // Calculate discount amount
        $discountAmount = $this->calculateAmount($discount, $subtotal);

        return [
            'discount'        => $discount,
            'discount_amount' => $discountAmount,
        ];
    }

    /**
     * Calculate the actual discount amount (respecting max_discount cap).
     */
    private function calculateAmount(Discount $discount, float $subtotal): float
    {
        if ($discount->type === 'percentage') {
            $amount = ($subtotal * $discount->value) / 100;

            // Apply max_discount cap if set
            if ($discount->max_discount !== null) {
                $amount = min($amount, (float) $discount->max_discount);
            }

            return round($amount, 2);
        }

        // FIXED_AMOUNT — cannot exceed subtotal
        return min((float) $discount->value, $subtotal);
    }

    /**
     * Check if the discount applies to any item in the cart.
     * If no restrictions are set, the discount applies globally.
     */
    private function checkEligibility(Discount $discount, array $items): void
    {
        $discount->loadMissing(['products', 'categories']);

        $hasProductRestrictions  = $discount->products->isNotEmpty();
        $hasCategoryRestrictions = $discount->categories->isNotEmpty();

        // No restrictions = applies to everything
        if (!$hasProductRestrictions && !$hasCategoryRestrictions) {
            return;
        }

        $eligibleProductIds  = $discount->products->pluck('id')->toArray();
        $eligibleCategoryIds = $discount->categories->pluck('id')->toArray();

        foreach ($items as $item) {
            $product = $item['product'];

            if (in_array($product->id, $eligibleProductIds)) {
                return;
            }

            if (in_array($product->category_id, $eligibleCategoryIds)) {
                return;
            }
        }

        throw new \DomainException('This discount does not apply to any items in your cart.');
    }
}
