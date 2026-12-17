<?php

namespace Modules\Restaurant\Models;

use Modules\Restaurant\Support\KitchenFlow;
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
        'status', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'kitchen_status',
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

        // Kitchen Display: a dish added to an order already in the kitchen is a new task, and a cancelled dish
        // may have been the one the order was waiting for.
        static::created(fn (OrderItem $item) => KitchenFlow::dishAdded($item));

        static::updated(function (OrderItem $item) {
            if ($item->wasChanged('status') && $item->isCancelled() && $item->order) {
                KitchenFlow::followSlowestDish($item->order);
            }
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
