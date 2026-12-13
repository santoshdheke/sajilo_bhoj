<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Restaurant\Support\Tenancy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableBooking extends Model
{
    protected $connection = 'restaurant';

    protected $fillable = [
        'table_id', 'name', 'phone', 'email',
        'booking_date', 'booking_time', 'party_size', 'notes', 'status',
    ];

    protected $casts = ['booking_date' => 'date'];

    /** Bookings have no branch of their own: only those at the current restaurant's tables are visible. */
    protected static function booted(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if (Tenancy::branch()) {
                $query->whereIn($query->qualifyColumn('table_id'), FloorTable::select('id'));
            }
        });
    }

    public function floorTable(): BelongsTo
    {
        return $this->belongsTo(FloorTable::class, 'table_id');
    }

    public function getTimeFormattedAttribute(): string
    {
        return \Carbon\Carbon::parse($this->booking_time)->format('h:i A');
    }
}
