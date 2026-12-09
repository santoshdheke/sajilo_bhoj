<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of an order. Lines are never deleted: they are cancelled (status = cancelled).
 *
 * The "active" global scope hides cancelled lines everywhere (totals, kitchen board,
 * reports, views). Use Order::allItems() or withoutGlobalScope('active') to include them.
 */
class OrderItem extends Model
{
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $connection = 'restaurant';

    protected $fillable = [
        'order_id', 'menu_item_id', 'name', 'quantity', 'price', 'subtotal', 'note',
        'status', 'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'price'        => 'float',
        'subtotal'     => 'float',
        'cancelled_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('active', function (Builder $query) {
            $query->where($query->qualifyColumn('status'), '!=', self::STATUS_CANCELLED);
        });

        static::saving(function (OrderItem $item) {
            $item->subtotal = round($item->quantity * $item->price, 2);
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function getTotalAttribute(): float
    {
        return $this->subtotal;
    }
}
