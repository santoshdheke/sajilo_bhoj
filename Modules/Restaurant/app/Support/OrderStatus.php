<?php

namespace Modules\Restaurant\Support;

use Modules\Restaurant\Models\KitchenColumn;

/**
 * Every status an order can have: the kitchen board's columns in board order, then served and cancelled.
 * All screens take names from here, so an order is called the same everywhere.
 */
class OrderStatus
{
    public const CLOSED = ['served', 'cancelled'];

    /** @return array<int, array{slug: string, name: string, color: string, is_closed: bool}> */
    public static function all(): array
    {
        $columns = KitchenColumn::orderBy('sort_order')->get(['name', 'slug', 'color'])
            ->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'color' => $c->color, 'is_closed' => false]);

        if ($columns->isEmpty()) {
            $columns = collect([['slug' => 'pending', 'name' => 'Pending', 'color' => 'warning', 'is_closed' => false]]);
        }

        return $columns->reject(fn ($c) => in_array($c['slug'], self::CLOSED, true))
            ->push(['slug' => 'served', 'name' => 'Served', 'color' => 'blue', 'is_closed' => true])
            ->push(['slug' => 'cancelled', 'name' => 'Cancelled', 'color' => 'red', 'is_closed' => true])
            ->values()->all();
    }

    /** @return array<int, string> */
    public static function slugs(): array
    {
        return array_column(self::all(), 'slug');
    }

    /** Badge class used in the admin tables. */
    public static function badge(string $slug): string
    {
        return match ($slug) {
            'pending', 'confirmed' => 'status-pending',
            'ready', 'served'      => 'status-ready',
            'cancelled'            => 'status-cancelled',
            default                => 'status-progress',
        };
    }
}
