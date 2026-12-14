<?php

namespace Modules\Shop\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * The shop's local time (config shop.timezone). Timestamps are stored in UTC, so "today" must be
 * turned into a UTC range before it is compared with created_at.
 */
class LocalTime
{
    public static function zone(): string
    {
        return config('shop.timezone') ?: 'Asia/Kathmandu';
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::zone());
    }

    /** Local date, "2026-12-14" — for date-only columns such as expense_date. */
    public static function today(): string
    {
        return self::now()->toDateString();
    }

    /** A stored timestamp in local time, formatted (not for date-only columns). */
    public static function format(?CarbonInterface $at, string $format = 'j M Y, g:i A'): string
    {
        return $at ? $at->copy()->setTimezone(self::zone())->format($format) : '';
    }

    /** @return array{0: Carbon, 1: Carbon} a local range in UTC, for whereBetween('created_at', ...) */
    public static function utc(CarbonInterface $from, CarbonInterface $to): array
    {
        $app = config('app.timezone');

        return [Carbon::instance($from)->setTimezone($app), Carbon::instance($to)->setTimezone($app)];
    }
}
