<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'discount_id',
        'subtotal',
        'discount_amount',
        'grand_total',
        'payment_status',
        'order_status',
        'shipping_name',
        'shipping_phone',
        'shipping_address',
        'notes',
    ];

    protected $casts = [
        'subtotal'        => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'grand_total'     => 'decimal:2',
    ];

    /**
     * Valid order status transitions.
     * Key = current status, Value = array of allowed next statuses.
     */
    public const VALID_TRANSITIONS = [
        'pending'    => ['confirmed', 'cancelled'],
        'confirmed'  => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped'    => ['delivered'],
        'delivered'  => [],
        'cancelled'  => [],
    ];

    /**
     * Statuses that allow cancellation.
     */
    public const CANCELLABLE_STATUSES = ['pending', 'confirmed'];

    // ─── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    public function canTransitionTo(string $newStatus): bool
    {
        $allowed = self::VALID_TRANSITIONS[$this->order_status] ?? [];
        return in_array($newStatus, $allowed);
    }

    public function isCancellable(): bool
    {
        return in_array($this->order_status, self::CANCELLABLE_STATUSES);
    }

    // ─── Scopes ────────────────────────────────────────────────────────────────

    public function scopeForCustomer($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('order_status', $status);
    }
}
