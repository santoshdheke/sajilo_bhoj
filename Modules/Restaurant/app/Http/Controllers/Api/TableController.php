<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\Room;
use Modules\Restaurant\Support\OrderStatus;

/** Rooms of the staff member's branch with their tables (for picking a table when taking an order). */
class TableController extends Controller
{
    public function rooms(): JsonResponse
    {
        // The open order of each table (latest one that isn't served or cancelled).
        $openOrders = Order::whereNotNull('table_id')
            ->whereNotIn('status', OrderStatus::CLOSED)
            ->latest('id')->get(['id', 'order_no', 'table_id', 'status', 'grand_total'])
            ->unique('table_id')->keyBy('table_id');

        $tables = FloorTable::withCount('chairs')->orderBy('table_no')->get()
            ->map(fn (FloorTable $t) => $this->tablePayload($t, $openOrders->get($t->id)))
            ->groupBy('room_id');

        $rooms = Room::orderBy('name')->get()->map(fn (Room $room) => [
            'id'          => $room->id,
            'name'        => $room->name,
            'description' => $room->description,
            'photo'       => $room->photo ? url(Storage::url($room->photo)) : null,
            'tables'      => $tables->get($room->id, collect())->values(),
        ]);

        return response()->json([
            'data' => [
                'rooms'             => $rooms,
                'unassigned_tables' => $tables->get('', collect())->values(),
            ],
        ]);
    }

    private function tablePayload(FloorTable $table, ?Order $openOrder): array
    {
        return [
            'id'          => $table->id,
            'room_id'     => $table->room_id,
            'table_no'    => $table->table_no,
            'capacity'    => $table->capacity,
            'chairs'      => $table->chairs_count,
            'status'      => $table->status,
            'description' => $table->description,
            'open_order'  => $openOrder ? [
                'id'          => $openOrder->id,
                'order_no'    => $openOrder->order_no,
                'status'      => $openOrder->status,
                'grand_total' => $openOrder->grand_total,
            ] : null,
        ];
    }
}
