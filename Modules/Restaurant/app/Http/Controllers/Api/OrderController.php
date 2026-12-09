<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\KitchenColumn;
use Modules\Restaurant\Models\MenuItem;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;

/**
 * Orders for the mobile app: place, update, cancel items, list (filter by status), show and change status.
 * Orders and their items are never deleted: an order is cancelled through its status, an item through cancelItem().
 * Statuses are the kitchen board's columns (pending, confirmed, preparing, ready, ...) plus served and cancelled.
 */
class OrderController extends Controller
{
    public const CLOSED_STATUSES = ['served', 'cancelled'];

    private const RELATIONS = ['allItems.canceller:id,name', 'table:id,table_no,room_id', 'creator:id,name'];

    /** All statuses an order can have, in board order. */
    public function statuses(): JsonResponse
    {
        return response()->json(['data' => $this->statusList()]);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|string',          // one status, comma-separated list, "open" or "closed"
            'table_id' => 'nullable|integer',
            'type'     => 'nullable|in:dine_in,takeaway,delivery',
            'date'     => 'nullable|date',
            'search'   => 'nullable|string|max:100',
            'mine'     => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Order::with(self::RELATIONS)->latest('id');

        if ($request->filled('status')) {
            match ($request->status) {
                'open'   => $query->whereNotIn('status', self::CLOSED_STATUSES),
                'closed' => $query->whereIn('status', self::CLOSED_STATUSES),
                default  => $query->whereIn('status', explode(',', $request->status)),
            };
        }

        $query->when($request->filled('table_id'), fn ($q) => $q->where('table_id', $request->table_id))
            ->when($request->filled('type'), fn ($q) => $q->where('order_type', $request->type))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->date))
            ->when($request->boolean('mine'), fn ($q) => $q->where('created_by', $request->user('staff_api')->id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn ($w) => $w->where('order_no', 'like', "%$s%")->orWhere('customer_name', 'like', "%$s%"));
            });

        $orders = $query->paginate($request->integer('per_page', 20))->withQueryString();
        $labels = collect($this->statusList())->pluck('name', 'slug');

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $o) => $this->orderPayload($o, $labels))->values(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page'    => $orders->lastPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
                'counts'       => Order::when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->date))
                    ->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::with(self::RELATIONS)->findOrFail($id);

        return response()->json(['data' => $this->orderPayload($order)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_type'           => 'required|in:dine_in,takeaway,delivery',
            'table_id'             => 'required_if:order_type,dine_in|nullable|integer',
            'customer_name'        => 'nullable|string|max:100',
            'notes'                => 'nullable|string|max:500',
            'items'                => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|integer',
            'items.*.qty'          => 'required|integer|min:1|max:99',
            'items.*.note'         => 'nullable|string|max:200',
        ]);

        $tableId = null;
        if ($data['order_type'] === 'dine_in') {
            $tableId = $this->tableId($data['table_id']);
            if ($tableId instanceof JsonResponse) {
                return $tableId;
            }
        }

        $dishes = $this->dishes($data['items'], 'items');
        if ($dishes instanceof JsonResponse) {
            return $dishes;
        }

        // New orders land in the kitchen board's first column.
        $firstStatus = KitchenColumn::orderBy('sort_order')->value('slug') ?? 'pending';
        $user = $request->user('staff_api');

        $order = DB::connection('restaurant')->transaction(function () use ($data, $dishes, $tableId, $firstStatus, $user) {
            $order = Order::create([
                'table_id'      => $tableId,
                'customer_name' => $data['customer_name'] ?? null,
                'order_type'    => $data['order_type'],
                'status'        => $firstStatus,
                'notes'         => $data['notes'] ?? null,
                'created_by'    => $user->id,
            ]);

            $this->addItems($order, $data['items'], $dishes);
            $order->recalcTotals();

            return $order;
        });

        $order->load(self::RELATIONS);

        return response()->json(['message' => 'Order placed successfully.', 'data' => $this->orderPayload($order)], 201);
    }

    /**
     * Update an open order: customer, notes, type/table, raise quantities or change notes of its items, add new items.
     * Quantities can't go down here: use cancelItem() so the cancellation is recorded.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $order = Order::with('items')->findOrFail($id);

        if ($closed = $this->rejectIfClosed($order)) {
            return $closed;
        }

        $data = $request->validate([
            'order_type'               => 'sometimes|in:dine_in,takeaway,delivery',
            'table_id'                 => 'nullable|integer',
            'customer_name'            => 'sometimes|nullable|string|max:100',
            'notes'                    => 'sometimes|nullable|string|max:500',
            'items'                    => 'sometimes|array',
            'items.*.id'               => 'required|integer',
            'items.*.qty'              => 'sometimes|integer|min:1|max:99',
            'items.*.note'             => 'sometimes|nullable|string|max:200',
            'add_items'                => 'sometimes|array',
            'add_items.*.menu_item_id' => 'required|integer',
            'add_items.*.qty'          => 'required|integer|min:1|max:99',
            'add_items.*.note'         => 'nullable|string|max:200',
        ]);

        $orderType = $data['order_type'] ?? $order->order_type;
        $tableId = null;
        if ($orderType === 'dine_in') {
            $wanted = $data['table_id'] ?? $order->table_id;
            if (! $wanted) {
                return response()->json(['message' => 'A table is required for dine in.', 'errors' => ['table_id' => ['A table is required for dine in.']]], 422);
            }
            $tableId = $this->tableId($wanted);
            if ($tableId instanceof JsonResponse) {
                return $tableId;
            }
        }

        // Only this order's active (not cancelled) lines can be changed.
        foreach ($data['items'] ?? [] as $i => $change) {
            $line = $order->items->firstWhere('id', $change['id']);
            if (! $line) {
                return response()->json(['message' => 'Item not found on this order (it may be cancelled).',
                    'errors' => ["items.$i.id" => ['Item not found on this order.']]], 422);
            }
            if (isset($change['qty']) && $change['qty'] < $line->quantity) {
                return response()->json(['message' => "Quantity can't be reduced here. Cancel the item (or part of it) instead.",
                    'errors' => ["items.$i.qty" => ['Use cancel to reduce the quantity.']]], 422);
            }
        }

        $dishes = collect();
        if (! empty($data['add_items'])) {
            $dishes = $this->dishes($data['add_items'], 'add_items');
            if ($dishes instanceof JsonResponse) {
                return $dishes;
            }
        }

        DB::connection('restaurant')->transaction(function () use ($order, $data, $orderType, $tableId, $dishes) {
            $order->fill(array_intersect_key($data, array_flip(['customer_name', 'notes'])));
            $order->order_type = $orderType;
            $order->table_id = $tableId;
            $order->save();

            foreach ($data['items'] ?? [] as $change) {
                $line = $order->items->firstWhere('id', $change['id']);
                if (isset($change['qty'])) {
                    $line->quantity = $change['qty'];
                }
                if (array_key_exists('note', $change)) {
                    $line->note = $change['note'];
                }
                $line->save();
            }

            $this->addItems($order, $data['add_items'] ?? [], $dishes);
            $order->recalcTotals();
        });

        $order->refresh()->load(self::RELATIONS);

        return response()->json(['message' => 'Order updated.', 'data' => $this->orderPayload($order)]);
    }

    /**
     * Cancel an item of an open order, or only part of its quantity ("qty"). The item is kept, marked cancelled,
     * and left out of the totals and the kitchen. When nothing is left on the order, the order is cancelled too.
     */
    public function cancelItem(Request $request, int $id, int $itemId): JsonResponse
    {
        $order = Order::findOrFail($id);

        if ($closed = $this->rejectIfClosed($order)) {
            return $closed;
        }

        $line = $order->items()->find($itemId);
        if (! $line) {
            return response()->json(['message' => 'Item not found on this order, or already cancelled.'], 404);
        }

        $data = $request->validate([
            'qty'    => 'nullable|integer|min:1|max:' . $line->quantity,
            'reason' => 'nullable|string|max:255',
        ]);

        $qty = $data['qty'] ?? $line->quantity;
        $cancellation = [
            'status'        => OrderItem::STATUS_CANCELLED,
            'cancel_reason' => $data['reason'] ?? null,
            'cancelled_by'  => $request->user('staff_api')->id,
            'cancelled_at'  => now(),
        ];

        DB::connection('restaurant')->transaction(function () use ($order, $line, $qty, $cancellation) {
            if ($qty < $line->quantity) {
                // Part of the line: the rest stays active, the cancelled part is recorded as its own line.
                $line->update(['quantity' => $line->quantity - $qty]);
                $line->replicate()->fill(['quantity' => $qty] + $cancellation)->save();
            } else {
                $line->update($cancellation);
            }

            $order->recalcTotals();

            if (! $order->items()->exists()) {
                $order->update(['status' => 'cancelled']);
            }
        });

        $order->refresh()->load(self::RELATIONS);

        return response()->json(['message' => 'Item cancelled.', 'data' => $this->orderPayload($order)]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $request->validate(['status' => ['required', 'string', Rule::in(collect($this->statusList())->pluck('slug'))]]);

        $order->update(['status' => $request->status]);
        $order->load(self::RELATIONS);

        return response()->json(['message' => 'Order status updated.', 'data' => $this->orderPayload($order)]);
    }

    private function rejectIfClosed(Order $order): ?JsonResponse
    {
        return in_array($order->status, self::CLOSED_STATUSES, true)
            ? response()->json(['message' => "This order is {$order->status} and can no longer be changed."], 422)
            : null;
    }

    /** The table must be one of this branch's tables (FloorTable is branch-scoped). */
    private function tableId(int $tableId): int|JsonResponse
    {
        return FloorTable::whereKey($tableId)->value('id')
            ?? response()->json(['message' => 'Table not found.', 'errors' => ['table_id' => ['Table not found.']]], 422);
    }

    /** Available dishes for the lines, keyed by id. Name and price always come from the menu, never from the app. */
    private function dishes(array $lines, string $field)
    {
        $dishes = MenuItem::whereHas('category')->where('is_available', true)
            ->whereIn('id', collect($lines)->pluck('menu_item_id'))->get()->keyBy('id');

        foreach ($lines as $i => $line) {
            if (! $dishes->has($line['menu_item_id'])) {
                return response()->json(['message' => 'One of the dishes is no longer available. Please refresh the menu and try again.',
                    'errors' => ["$field.$i.menu_item_id" => ['Dish not available.']]], 422);
            }
        }

        return $dishes;
    }

    private function addItems(Order $order, array $lines, $dishes): void
    {
        foreach ($lines as $line) {
            $dish = $dishes[$line['menu_item_id']];
            $order->items()->create([
                'menu_item_id' => $dish->id,
                'name'         => $dish->name,
                'quantity'     => $line['qty'],
                'price'        => $dish->price,
                'note'         => $line['note'] ?? null,
            ]);
        }
    }

    /** Kitchen columns of the branch, then served and cancelled. */
    private function statusList(): array
    {
        $columns = KitchenColumn::orderBy('sort_order')->get(['name', 'slug', 'color'])
            ->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'color' => $c->color, 'is_closed' => false]);

        if ($columns->isEmpty()) {
            $columns = collect([['slug' => 'pending', 'name' => 'Pending', 'color' => 'warning', 'is_closed' => false]]);
        }

        return $columns->reject(fn ($c) => in_array($c['slug'], self::CLOSED_STATUSES, true))
            ->push(['slug' => 'served', 'name' => 'Served', 'color' => 'blue', 'is_closed' => true])
            ->push(['slug' => 'cancelled', 'name' => 'Cancelled', 'color' => 'red', 'is_closed' => true])
            ->values()->all();
    }

    private function orderPayload(Order $order, $labels = null): array
    {
        $labels ??= collect($this->statusList())->pluck('name', 'slug');

        return [
            'id'              => $order->id,
            'order_no'        => $order->order_no,
            'order_type'      => $order->order_type,
            'order_type_label'=> $order->order_type_label,
            'status'          => $order->status,
            'status_label'    => $labels[$order->status] ?? ucfirst($order->status),
            'customer_name'   => $order->customer_name,
            'notes'           => $order->notes,
            'table'           => $order->table ? ['id' => $order->table->id, 'table_no' => $order->table->table_no, 'room_id' => $order->table->room_id] : null,
            'created_by'      => $order->creator ? ['id' => $order->creator->id, 'name' => $order->creator->name] : null,
            'subtotal'        => (float) $order->subtotal,
            'discount'        => (float) $order->discount,
            'tax'             => (float) $order->tax,
            'grand_total'     => (float) $order->grand_total,
            // Active items make up the totals; cancelled ones are listed for the record.
            'items'           => $order->allItems->map(fn (OrderItem $i) => [
                'id'            => $i->id,
                'menu_item_id'  => $i->menu_item_id,
                'name'          => $i->name,
                'quantity'      => (int) $i->quantity,
                'price'         => $i->price,
                'subtotal'      => $i->subtotal,
                'note'          => $i->note,
                'status'        => $i->status,
                'cancel_reason' => $i->cancel_reason,
                'cancelled_by'  => $i->canceller ? ['id' => $i->canceller->id, 'name' => $i->canceller->name] : null,
                'cancelled_at'  => $i->cancelled_at?->toIso8601String(),
            ])->values(),
            'created_at'      => $order->created_at?->toIso8601String(),
            'updated_at'      => $order->updated_at?->toIso8601String(),
        ];
    }
}
