<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $cart = $this->getOrCreateCart($request->user());
        $cart->load(['items.product.inventory', 'items.product.primaryImage', 'items.product.category']);

        return $this->success(new CartResource($cart), 'Customer shopping cart.');
    }

    public function addItem(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity'   => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::with('inventory')->findOrFail($request->product_id);

        if (!$product->is_active) {
            return $this->error('Product is no longer available.', 422);
        }

        $availableStock = $product->inventory?->quantity ?? 0;
        if ($availableStock < 1) {
            return $this->error('Product is currently out of stock.', 422);
        }

        $cart = $this->getOrCreateCart($request->user());
        $existingItem = $cart->items()->where('product_id', $product->id)->first();

        $newQuantity = ($existingItem?->quantity ?? 0) + $request->quantity;

        if ($newQuantity > $availableStock) {
            return $this->error("Cannot add {$request->quantity} more. Maximum available stock is {$availableStock}.", 422);
        }

        if ($existingItem) {
            $existingItem->update(['quantity' => $newQuantity]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity'   => $request->quantity,
            ]);
        }

        $cart->load(['items.product.inventory', 'items.product.primaryImage']);

        return $this->success(new CartResource($cart), 'Item added to cart.');
    }

    public function updateItem(Request $request, CartItem $cartItem): JsonResponse
    {
        // IDOR Check: Ensure item belongs to user's cart
        if ($cartItem->cart->user_id !== $request->user()->id) {
            return $this->forbidden('Access denied.');
        }

        $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::with('inventory')->findOrFail($cartItem->product_id);
        $availableStock = $product->inventory?->quantity ?? 0;

        if ($request->quantity > $availableStock) {
            return $this->error("Cannot update quantity to {$request->quantity}. Available stock is {$availableStock}.", 422);
        }

        $cartItem->update(['quantity' => $request->quantity]);

        $cart = $cartItem->cart->load(['items.product.inventory', 'items.product.primaryImage']);

        return $this->success(new CartResource($cart), 'Cart quantity updated.');
    }

    public function removeItem(Request $request, CartItem $cartItem): JsonResponse
    {
        // IDOR Check
        if ($cartItem->cart->user_id !== $request->user()->id) {
            return $this->forbidden('Access denied.');
        }

        $cart = $cartItem->cart;
        $cartItem->delete();

        $cart->load(['items.product.inventory', 'items.product.primaryImage']);

        return $this->success(new CartResource($cart), 'Item removed from cart.');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->getOrCreateCart($request->user());
        $cart->items()->delete();

        return $this->success(new CartResource($cart->load('items')), 'Cart cleared.');
    }

    private function getOrCreateCart($user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }
}
