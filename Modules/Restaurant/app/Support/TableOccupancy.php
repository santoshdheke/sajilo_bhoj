<?php

namespace Modules\Restaurant\Support;

use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\Order;

/**
 * Keeps a table's status in step with its dine-in orders.
 *
 * A new open order marks the table occupied. Serving does not free it — the guests are still eating —
 * so staff set it to Cleaning / Available when they leave. A cancelled, deleted or moved order
 * frees the table again if nobody else is seated there.
 */
class TableOccupancy
{
    /** Guests of an order served this recently are assumed to be still at the table. */
    private const SEATED_HOURS = 3;

    public static function occupy(Order $order): void
    {
        if ($order->table_id && $order->order_type === 'dine_in' && ! in_array($order->status, OrderStatus::CLOSED, true)) {
            FloorTable::withoutGlobalScopes()->whereKey($order->table_id)->update(['status' => 'occupied']);
        }
    }

    public static function release(?int $tableId): void
    {
        if (! $tableId) {
            return;
        }

        $inUse = Order::withoutGlobalScopes()->where('table_id', $tableId)
            ->where(fn ($q) => $q->whereNotIn('status', OrderStatus::CLOSED)
                ->orWhere(fn ($s) => $s->where('status', 'served')->where('updated_at', '>=', now()->subHours(self::SEATED_HOURS))))
            ->exists();

        if (! $inUse) {
            FloorTable::withoutGlobalScopes()->whereKey($tableId)->where('status', 'occupied')->update(['status' => 'available']);
        }
    }
}
