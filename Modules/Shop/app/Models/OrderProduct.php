<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderProduct extends Model
{
    protected $connection = 'shop';

    protected $fillable = ['order_id', 'product_id', 'unit_price', 'unit_cost', 'attribute_description', 'quantity'];

    protected $casts = ['attribute_description' => 'array', 'unit_price' => 'decimal:2', 'unit_cost' => 'decimal:2'];

    protected static function booted(): void
    {
        // Keep the cost price of the day, so changing it later doesn't change past profit.
        static::creating(fn (self $line) => $line->unit_cost ??= $line->product?->cost_price);
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    /** @return array<int, array{title:string, value:string}> chosen attributes + order form answers */
    public function getOptionsAttribute(): array { return \Modules\Shop\Support\ProductOptions::describe($this->attribute_description); }

    public function getLineTotalAttribute(): float { return (float) $this->unit_price * $this->quantity; }
    // Sold before the product had a cost price: use the current one.
    public function getLineCostAttribute(): float { return (float) ($this->unit_cost ?? $this->product?->cost_price) * $this->quantity; }
}
