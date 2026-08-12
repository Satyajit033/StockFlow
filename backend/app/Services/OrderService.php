<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly DiscountService  $discountService
    ) {}

    /**
     * Create an order from the user's cart.
     * This method is ATOMIC: order + order items + inventory + stock movements
     * all succeed or all rollback.
     *
     * @throws \DomainException  When stock is insufficient or discount is invalid.
     * @throws \RuntimeException When cart is empty.
     */
    public function createFromCart(
        User $user,
        array $shippingData,
        ?string $discountCode = null
    ): Order {
        $cart = $user->cart()->with('items.product.inventory')->first();

        if (!$cart || $cart->items->isEmpty()) {
            throw new \RuntimeException('Cannot place order: cart is empty.');
        }

        return DB::transaction(function () use ($user, $cart, $shippingData, $discountCode) {

            // ── 1. Validate and price all items server-side ─────────────────────
            $items = [];
            $subtotal = 0;

            foreach ($cart->items as $cartItem) {
                $product = $cartItem->product;

                if (!$product || !$product->is_active) {
                    throw new \DomainException(
                        "Product \"{$product?->name}\" is no longer available."
                    );
                }

                if (!$this->inventoryService->hasStock($product, $cartItem->quantity)) {
                    $available = $product->inventory?->quantity ?? 0;
                    throw new \DomainException(
                        "Insufficient stock for \"{$product->name}\". Available: {$available}, Requested: {$cartItem->quantity}."
                    );
                }

                $lineTotal = $product->selling_price * $cartItem->quantity;
                $subtotal += $lineTotal;

                $items[] = [
                    'product'      => $product,
                    'quantity'     => $cartItem->quantity,
                    'unit_price'   => $product->selling_price,
                    'line_total'   => $lineTotal,
                ];
            }

            // ── 2. Validate discount ────────────────────────────────────────────
            $discount = null;
            $discountAmount = 0;

            if ($discountCode) {
                $validationResult = $this->discountService->validate($discountCode, $subtotal, $items);
                $discount = $validationResult['discount'];
                $discountAmount = $validationResult['discount_amount'];
            }

            $grandTotal = max(0, $subtotal - $discountAmount);

            // ── 3. Create order ─────────────────────────────────────────────────
            $order = Order::create([
                'user_id'          => $user->id,
                'discount_id'      => $discount?->id,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discountAmount,
                'grand_total'      => $grandTotal,
                'payment_status'   => 'pending',
                'order_status'     => 'pending',
                'shipping_name'    => $shippingData['name'],
                'shipping_phone'   => $shippingData['phone'],
                'shipping_address' => $shippingData['address'],
                'notes'            => $shippingData['notes'] ?? null,
            ]);

            // ── 4. Create order items + deduct stock ────────────────────────────
            foreach ($items as $item) {
                $order->items()->create([
                    'product_id'   => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'product_sku'  => $item['product']->sku,
                    'unit_price'   => $item['unit_price'],
                    'quantity'     => $item['quantity'],
                    'subtotal'     => $item['line_total'],
                ]);

                // Deduct inventory and create SALE movement
                $this->inventoryService->deductForSale(
                    $item['product'],
                    $item['quantity'],
                    (string) $order->id,
                    $user->id
                );
            }

            // ── 5. Increment discount usage ─────────────────────────────────────
            if ($discount) {
                $discount->increment('used_count');
            }

            // ── 6. Clear the cart ───────────────────────────────────────────────
            $cart->items()->delete();

            return $order->load(['items', 'discount']);
        });
    }

    /**
     * Cancel an eligible order and restore stock.
     *
     * @throws \DomainException When order is not in a cancellable state.
     */
    public function cancelOrder(Order $order, ?int $performedBy = null): Order
    {
        if (!$order->isCancellable()) {
            throw new \DomainException(
                "Order #{$order->id} cannot be cancelled. Current status: {$order->order_status}."
            );
        }

        return DB::transaction(function () use ($order, $performedBy) {
            // Restore stock for all order items
            $order->items()->with('product')->get()->each(function ($item) use ($order, $performedBy) {
                if ($item->product) {
                    $this->inventoryService->restoreFromCancellation(
                        $item->product,
                        $item->quantity,
                        (string) $order->id,
                        $performedBy
                    );
                }
            });

            $order->update(['order_status' => 'cancelled']);

            return $order->fresh();
        });
    }

    /**
     * Update an order's status, enforcing valid transitions.
     *
     * @throws \DomainException When the transition is not allowed.
     */
    public function updateStatus(Order $order, string $newStatus): Order
    {
        if (!$order->canTransitionTo($newStatus)) {
            throw new \DomainException(
                "Cannot transition order #{$order->id} from '{$order->order_status}' to '{$newStatus}'."
            );
        }

        $order->update(['order_status' => $newStatus]);

        return $order->fresh();
    }
}
