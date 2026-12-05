<?php

namespace Modules\Restaurant\Support;

/** Small display helpers for the website customer's account pages. */
class AccountUi
{
    /** Kitchen order status => [label, css class, icon] */
    public const STATUS = [
        'pending'   => ['Order placed', 'st-pending',   'bi-hourglass-split'],
        'confirmed' => ['Accepted',     'st-confirmed', 'bi-check2-circle'],
        'preparing' => ['Cooking',      'st-preparing', 'bi-fire'],
        'ready'     => ['Ready',        'st-ready',     'bi-bell'],
        'served'    => ['Served',       'st-served',    'bi-check-circle-fill'],
        'cancelled' => ['Cancelled',    'st-cancelled', 'bi-x-circle'],
    ];

    /** The steps an order goes through, for the progress tracker. */
    public const STEPS = ['pending', 'confirmed', 'preparing', 'ready', 'served'];

    public static function status(?string $status): array
    {
        return self::STATUS[$status] ?? [ucfirst((string) $status), 'st-pending', 'bi-circle'];
    }

    /** "Rs. 1,250" / "Rs. 99.50" */
    public static function money(mixed $amount, ?string $symbol = null): string
    {
        $amount = (float) $amount;

        return ($symbol ?: 'Rs.') . ' ' . number_format($amount, floor($amount) == $amount ? 0 : 2);
    }

    public static function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
