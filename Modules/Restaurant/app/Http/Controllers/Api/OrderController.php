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

/**
 * Orders for the mobile app: place, list (filter by status), show and change status.
 * Statuses are the kitchen board's columns (pending, confirmed, preparing, ready, ...) plus served and cancelled.
 */
class OrderController extends Controller
{
    public const CLOSED_STATUSES = ['served', 'cancelled'];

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

        $query = Order::with(['items', 'table:id,table_no,room_id', 'creator:id,name'])->latest('id');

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
        $order = Order::with(['items', 'table:id,table_no,room_id', 'creator:id,name'])->findOrFail($id);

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

        // The table must be one of this branch's tables (FloorTable is branch-scoped).
        $tableId = null;
        if ($data['order_type'] === 'dine_in') {
            $table = FloorTable::find($data['table_id']);
            if (! $table) {
                return response()->json(['message' => 'Table not found.', 'errors' => ['table_id' => ['Table not found.']]], 422);
            }
            $tableId = $table->id;
        }

        // Name and price always come from the menu, never from the app.
        $dishes = MenuItem::whereHas('category')->where('is_available', true)
            ->whereIn('id', collect($data['items'])->pluck('menu_item_id'))->get()->keyBy('id');
        foreach ($data['items'] as $i => $item) {
            if (! $dishes->has($item['menu_item_id'])) {
                return response()->json(['message' => 'One of the dishes is no longer available. Please refresh the menu and try again.',
                    'errors' => ["items.$i.menu_item_id" => ['Dish not available.']]], 422);
            }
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

            foreach ($data['items'] as $item) {
                $dish = $dishes[$item['menu_item_id']];
                $order->items()->create([
                    'menu_item_id' => $dish->id,
                    'name'         => $dish->name,
                    'quantity'     => $item['qty'],
                    'price'        => $dish->price,
                    'note'         => $item['note'] ?? null,
                ]);
            }

            $order->recalcTotals();

            return $order;
        });

        $order->load(['items', 'table:id,table_no,room_id', 'creator:id,name']);

        return response()->json(['message' => 'Order placed successfully.', 'data' => $this->orderPayload($order)], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $request->validate(['status' => ['required', 'string', Rule::in(collect($this->statusList())->pluck('slug'))]]);

        $order->update(['status' => $request->status]);
        $order->load(['items', 'table:id,table_no,room_id', 'creator:id,name']);

        return response()->json(['message' => 'Order status updated.', 'data' => $this->orderPayload($order)]);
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
            'items'           => $order->items->map(fn ($i) => [
                'id'           => $i->id,
                'menu_item_id' => $i->menu_item_id,
                'name'         => $i->name,
                'quantity'     => (int) $i->quantity,
                'price'        => $i->price,
                'subtotal'     => $i->subtotal,
                'note'         => $i->note,
            ])->values(),
            'created_at'      => $order->created_at?->toIso8601String(),
            'updated_at'      => $order->updated_at?->toIso8601String(),
        ];
    }
}
