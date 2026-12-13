<?php

namespace Modules\Restaurant\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * The restaurant's local time (config restaurant.timezone). Timestamps are stored in UTC, so
 * "today" must be turned into a UTC range before it is compared with created_at.
 */
class LocalTime
{
    public static function zone(): string
    {
        return config('restaurant.timezone') ?: 'Asia/Kathmandu';
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::zone());
    }

    /** Local date, "2026-12-13" — for date-only columns such as booking_date. */
    public static function today(): string
    {
        return self::now()->toDateString();
    }

    /** A stored timestamp in local time, formatted. */
    public static function format(?CarbonInterface $at, string $format = 'd M Y, h:i A'): string
    {
        return $at ? $at->copy()->setTimezone(self::zone())->format($format) : '';
    }

    /** Start and end of a local day, in UTC, for whereBetween('created_at', ...). */
    public static function day(?string $date = null): array
    {
        $day = $date ? Carbon::parse($date, self::zone()) : self::now();

        return self::utc($day->copy()->startOfDay(), $day->copy()->endOfDay());
    }

    /** Start and end of the current local month, in UTC. */
    public static function month(): array
    {
        return self::utc(self::now()->startOfMonth(), self::now()->endOfMonth());
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function utc(CarbonInterface $from, CarbonInterface $to): array
    {
        $app = config('app.timezone');

        return [Carbon::instance($from)->setTimezone($app), Carbon::instance($to)->setTimezone($app)];
    }

    /**
     * Served revenue per local day for the last $days days: ['2026-12-13' => 1310.8, ...] (days without sales are 0).
     * Grouped here, not in SQL: DATE(created_at) would split the days at UTC midnight.
     */
    public static function dailyRevenue(int $days): \Illuminate\Support\Collection
    {
        $first  = self::now()->subDays($days - 1)->startOfDay();
        $totals = \Modules\Restaurant\Models\Order::where('status', 'served')
            ->whereBetween('created_at', self::utc($first, self::now()->endOfDay()))
            ->get(['created_at', 'grand_total'])
            ->groupBy(fn ($o) => self::format($o->created_at, 'Y-m-d'))
            ->map(fn ($orders) => (float) $orders->sum('grand_total'));

        return collect(range(0, $days - 1))
            ->mapWithKeys(fn ($i) => [($d = $first->copy()->addDays($i)->toDateString()) => $totals[$d] ?? 0.0]);
    }
}
