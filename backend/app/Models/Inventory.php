<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $fillable = [
        'product_id',
        'quantity',
        'reserved_quantity',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'reserved_quantity' => 'integer',
    ];

    protected $appends = ['available_quantity', 'stock_status'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Available = quantity - reserved (for future reservation logic).
     */
    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity - $this->reserved_quantity);
    }

    /**
     * Stock status based on quantity vs threshold.
     */
    public function getStockStatusAttribute(): string
    {
        $threshold = $this->product?->low_stock_threshold ?? 10;

        if ($this->quantity === 0) {
            return 'out_of_stock';
        }

        if ($this->quantity <= $threshold) {
            return 'low_stock';
        }

        return 'in_stock';
    }
}
