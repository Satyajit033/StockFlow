<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Stock In: add stock to a product's inventory.
     * Creates a STOCK_IN movement record.
     */
    public function stockIn(
        Product $product,
        int $quantity,
        string $reference = '',
        string $note = '',
        ?int $performedBy = null
    ): Inventory {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Stock-in quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($product, $quantity, $reference, $note, $performedBy) {
            $inventory = $this->getOrCreateInventory($product);
            $previousStock = $inventory->quantity;
            $newStock = $previousStock + $quantity;

            $inventory->update(['quantity' => $newStock]);

            StockMovement::create([
                'product_id'     => $product->id,
                'user_id'        => $performedBy ?? Auth::id(),
                'type'           => 'stock_in',
                'quantity'       => $quantity,
                'previous_stock' => $previousStock,
                'new_stock'      => $newStock,
                'reference'      => $reference,
                'note'           => $note,
            ]);

            return $inventory->fresh();
        });
    }

    /**
     * Adjust stock: either up (adjustment_in) or down (adjustment_out).
     * A negative quantity = adjustment out (removes stock).
     */
    public function adjust(
        Product $product,
        int $quantity,
        string $reason = '',
        ?int $performedBy = null
    ): Inventory {
        if ($quantity === 0) {
            throw new \InvalidArgumentException('Adjustment quantity cannot be zero.');
        }

        return DB::transaction(function () use ($product, $quantity, $reason, $performedBy) {
            $inventory = $this->getOrCreateInventory($product);
            $previousStock = $inventory->quantity;
            $newStock = $previousStock + $quantity;

            if ($newStock < 0) {
                throw new \DomainException(
                    "Adjustment would result in negative stock. Current: {$previousStock}, Adjustment: {$quantity}."
                );
            }

            $movementType = $quantity > 0 ? 'adjustment_in' : 'adjustment_out';

            $inventory->update(['quantity' => $newStock]);

            StockMovement::create([
                'product_id'     => $product->id,
                'user_id'        => $performedBy ?? Auth::id(),
                'type'           => $movementType,
                'quantity'       => abs($quantity),
                'previous_stock' => $previousStock,
                'new_stock'      => $newStock,
                'reference'      => $reason,
                'note'           => $reason,
            ]);

            return $inventory->fresh();
        });
    }

    /**
     * Deduct stock when a sale (order) is placed.
     * Creates a SALE movement record.
     * MUST be called within a transaction from the calling service.
     */
    public function deductForSale(
        Product $product,
        int $quantity,
        string $orderReference = '',
        ?int $performedBy = null
    ): Inventory {
        $inventory = $this->getOrCreateInventory($product);
        $previousStock = $inventory->quantity;
        $newStock = $previousStock - $quantity;

        if ($newStock < 0) {
            throw new \DomainException(
                "Insufficient stock for product [{$product->name}]. Available: {$previousStock}, Requested: {$quantity}."
            );
        }

        $inventory->update(['quantity' => $newStock]);

        StockMovement::create([
            'product_id'     => $product->id,
            'user_id'        => $performedBy ?? Auth::id(),
            'type'           => 'sale',
            'quantity'       => $quantity,
            'previous_stock' => $previousStock,
            'new_stock'      => $newStock,
            'reference'      => $orderReference,
            'note'           => "Sold via order #{$orderReference}",
        ]);

        return $inventory->fresh();
    }

    /**
     * Restore stock when an eligible order is cancelled.
     * Creates a compensating movement (adjustment_in) record.
     * MUST be called within a transaction from the calling service.
     */
    public function restoreFromCancellation(
        Product $product,
        int $quantity,
        string $orderReference = '',
        ?int $performedBy = null
    ): Inventory {
        $inventory = $this->getOrCreateInventory($product);
        $previousStock = $inventory->quantity;
        $newStock = $previousStock + $quantity;

        $inventory->update(['quantity' => $newStock]);

        StockMovement::create([
            'product_id'     => $product->id,
            'user_id'        => $performedBy ?? Auth::id(),
            'type'           => 'adjustment_in',
            'quantity'       => $quantity,
            'previous_stock' => $previousStock,
            'new_stock'      => $newStock,
            'reference'      => $orderReference,
            'note'           => "Stock restored from cancelled order #{$orderReference}",
        ]);

        return $inventory->fresh();
    }

    /**
     * Check if sufficient stock is available (without deducting).
     */
    public function hasStock(Product $product, int $requiredQuantity): bool
    {
        $inventory = $product->inventory;
        if (!$inventory) {
            return false;
        }
        return $inventory->quantity >= $requiredQuantity;
    }

    /**
     * Get or create an inventory record for a product.
     */
    private function getOrCreateInventory(Product $product): Inventory
    {
        return Inventory::firstOrCreate(
            ['product_id' => $product->id],
            ['quantity' => 0, 'reserved_quantity' => 0]
        );
    }
}
