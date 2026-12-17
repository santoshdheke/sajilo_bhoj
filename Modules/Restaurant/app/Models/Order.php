<?php

namespace Modules\Restaurant\Models;

use Modules\Restaurant\Models\Concerns\BelongsToBranch;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;
use Modules\Restaurant\Support\KitchenFlow;
use Modules\Restaurant\Support\OrderNumber;
use Modules\Restaurant\Support\OrderStatus;
use Modules\Restaurant\Support\TableOccupancy;
use Modules\Restaurant\Support\Tax;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use BelongsToBranch, BelongsToCompany;

    protected $connection = 'restaurant';

    protected $fillable = [
        'company_id', 'branch_id', 'table_id', 'customer_id', 'order_no',
        'customer_name', 'order_type', 'subtotal', 'discount', 'tax_percent', 'tax',
        'grand_total', 'status', 'created_by', 'notes',
    ];

    protected $casts = [
        'subtotal'    => 'float',
        'discount'    => 'float',
        'tax_percent' => 'float',
        'tax'         => 'float',
        'grand_total' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (! $order->order_no) {
                $order->order_no = OrderNumber::next((int) $order->company_id);
            }
            $order->tax_percent ??= Tax::percent((int) $order->company_id);

            if (! $order->created_by && auth()->check()) {
                $order->created_by = auth()->id();
            }
        });

        static::created(fn (Order $order) => TableOccupancy::occupy($order));

        static::updated(function (Order $order) {
            $wasClosed = in_array($order->getOriginal('status'), OrderStatus::CLOSED, true);
            $moved     = $order->wasChanged('table_id') || $order->wasChanged('order_type');

            if ($moved) {
                TableOccupancy::release($order->getOriginal('table_id'));
            }
            if ($moved || ($order->wasChanged('status') && $wasClosed)) {
                TableOccupancy::occupy($order);
            }
            if ($order->wasChanged('status') && $order->status === 'cancelled') {
                TableOccupancy::release($order->table_id);
            }

            // The whole order moved on the kitchen board (or from the waiter app): its dishes move with it.
            if ($order->wasChanged('status')) {
                KitchenFlow::orderMoved($order);
            }
        });

        static::deleted(fn (Order $order) => TableOccupancy::release($order->table_id));
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(FloorTable::class, 'table_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Every line including cancelled ones (items() hides cancelled lines). */
    public function allItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->withoutGlobalScope('active');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function kitchenTicket(): HasOne
    {
        return $this->hasOne(KitchenTicket::class);
    }

    public function recalcTotals(): void
    {
        // items() excludes cancelled lines, so they don't count towards the bill.
        $subtotal = (float) $this->items()->sum(DB::raw('quantity * price'));
        $taxable = max(0, $subtotal - $this->discount);
        $tax = Tax::amount($taxable, (float) $this->tax_percent);

        $this->update(['subtotal' => $subtotal, 'tax' => $tax, 'grand_total' => round($taxable + $tax, 2)]);
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return match ($this->order_type) {
            'dine_in'  => 'Dine In',
            'takeaway' => 'Takeaway',
            'delivery' => 'Delivery',
            default    => ucfirst($this->order_type),
        };
    }
}
