<?php

namespace Modules\Restaurant\Support;

use Modules\Restaurant\Models\KitchenColumn;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;

/**
 * Keeps an order and its dishes in step on the Kitchen Display.
 *
 * An order waits in the board's first column as one card. Once it moves on (accepted), every dish line becomes
 * its own task, because the cook makes the dishes one by one: OrderItem::kitchen_status says which column a
 * dish is in. The order follows its slowest dish, so the order's status (used by the dashboard, the waiter app
 * and the customer pages) only reaches the last column ("Ready") when every dish has.
 *
 * Moving the whole order (dragging its card, the order modal, the waiter app, the orders screen) moves every
 * dish with it.
 */
class KitchenFlow
{
    /** True while the order is being moved to follow its dishes, so Order's "updated" hook doesn't move them back. */
    private static bool $syncing = false;

    /**
     * Column slugs of the order's branch, in board order. Read by branch_id rather than through the branch
     * scope, so this also works without a request (queue, console).
     *
     * @return array<int, string>
     */
    public static function slugs(Order $order): array
    {
        return KitchenColumn::withoutGlobalScope('branch')
            ->where('branch_id', $order->branch_id)
            ->orderBy('sort_order')
            ->pluck('slug')
            ->all();
    }

    /** The columns where an order is split into dish tasks: every column after the first. */
    public static function splitSlugs(Order $order): array
    {
        return array_slice(self::slugs($order), 1);
    }

    public static function isSplit(Order $order, ?array $splitSlugs = null): bool
    {
        return in_array($order->status, $splitSlugs ?? self::splitSlugs($order), true);
    }

    /** The column a dish is shown in: its own, or its order's when it has none yet. */
    public static function dishColumn(OrderItem $item, Order $order, array $splitSlugs): string
    {
        return in_array($item->kitchen_status, $splitSlugs, true) ? $item->kitchen_status : $order->status;
    }

    /** The whole order moved to another column: every dish goes with it. */
    public static function orderMoved(Order $order): void
    {
        if (self::$syncing || in_array($order->status, OrderStatus::CLOSED, true)) {
            return;
        }

        // Back in the first column (or a status that isn't a column): the dishes follow the order again.
        $status = self::isSplit($order) ? $order->status : null;

        $order->items()->update(['kitchen_status' => $status]);
    }

    /** A dish was added to an order that is already in the kitchen: it is a new task in the second column. */
    public static function dishAdded(OrderItem $item): void
    {
        $order = $item->order;
        if (! $order || $item->isCancelled()) {
            return;
        }

        $split = self::splitSlugs($order);
        if (! self::isSplit($order, $split)) {
            return;
        }

        $item->kitchen_status = $split[0];
        $item->saveQuietly();

        self::followSlowestDish($order);
    }

    /** Move one dish to another column, then let the order follow its slowest dish. */
    public static function moveDish(Order $order, OrderItem $item, string $status): void
    {
        $item->update(['kitchen_status' => $status]);

        self::followSlowestDish($order);
    }

    /** Set the order's status to the column of its slowest (furthest back) active dish. */
    public static function followSlowestDish(Order $order): void
    {
        $order->refresh();

        $split = self::splitSlugs($order);
        if (! self::isSplit($order, $split)) {
            return;
        }

        $dishes = $order->items()->get();
        if ($dishes->isEmpty()) {
            return;
        }

        $slowest = $dishes->map(fn (OrderItem $item) => array_search(self::dishColumn($item, $order, $split), $split, true))->min();
        $status  = $split[$slowest];

        if ($order->status !== $status) {
            self::$syncing = true;
            try {
                $order->update(['status' => $status]);
            } finally {
                self::$syncing = false;
            }
        }
    }
}
