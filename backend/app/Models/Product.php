<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'description',
        'selling_price',
        'cost_price',
        'low_stock_threshold',
        'is_active',
    ];

    protected $casts = [
        'selling_price'       => 'decimal:2',
        'cost_price'          => 'decimal:2',
        'is_active'           => 'boolean',
        'low_stock_threshold' => 'integer',
    ];

    // ─── Relationships ─────────────────────────────────────────────────────────

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class, 'discount_products');
    }

    // ─── Computed Attributes ───────────────────────────────────────────────────

    /**
     * Get the stock status based on inventory quantity and threshold.
     * Returns: 'in_stock' | 'low_stock' | 'out_of_stock'
     */
    public function getStockStatusAttribute(): string
    {
        $qty = $this->inventory?->quantity ?? 0;
        $threshold = $this->low_stock_threshold;

        if ($qty === 0) {
            return 'out_of_stock';
        }

        if ($qty <= $threshold) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    /**
     * Get the primary image URL.
     */
    public function getPrimaryImageUrlAttribute(): ?string
    {
        $image = $this->primaryImage ?? $this->images->first();
        return $image ? asset('storage/' . $image->path) : null;
    }

    // ─── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock($query)
    {
        return $query->whereHas('inventory', function ($q) {
            $q->whereRaw('quantity > 0 AND quantity <= products.low_stock_threshold');
        });
    }

    public function scopeOutOfStock($query)
    {
        return $query->whereHas('inventory', function ($q) {
            $q->where('quantity', 0);
        });
    }
}
