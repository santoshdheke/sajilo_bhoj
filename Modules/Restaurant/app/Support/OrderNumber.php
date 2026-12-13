<?php

namespace Modules\Restaurant\Support;

use Illuminate\Support\Facades\DB;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\Setting;

/**
 * Order numbers (ORD-0001, ORD-0002, ...) counted per restaurant, so they don't skip and don't reveal
 * how many orders other restaurants have. A deleted order's number is not used again.
 */
class OrderNumber
{
    private const KEY = 'last_order_number';

    public static function next(int $companyId): string
    {
        return DB::connection('restaurant')->transaction(function () use ($companyId) {
            Setting::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $companyId, 'key' => self::KEY],
                ['value' => self::highest($companyId)],
            );

            // Locked until the order is saved: two orders at the same moment can't get the same number.
            $counter = Setting::withoutGlobalScopes()->where('company_id', $companyId)->where('key', self::KEY)
                ->lockForUpdate()->first();
            $next = (int) $counter->value + 1;
            $counter->update(['value' => $next]);

            return 'ORD-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }

    /** Highest number already used (restaurants that had orders before this counter existed). */
    private static function highest(int $companyId): int
    {
        return (int) Order::withoutGlobalScopes()->where('company_id', $companyId)->pluck('order_no')
            ->map(fn ($no) => (int) preg_replace('/^ORD-/', '', (string) $no))->max();
    }
}
