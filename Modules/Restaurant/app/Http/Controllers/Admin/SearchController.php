<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\MenuItem;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Support\Money;
use Modules\Restaurant\Support\OrderStatus;

/** The search box in the admin header: orders, tables and menu items, limited to what the person may open. */
class SearchController extends Controller
{
    private const LIMIT = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? ''));
        if ($term === '') {
            return response()->json(['results' => []]);
        }

        $like    = '%' . addcslashes($term, '%_\\') . '%';
        $user    = $request->user();
        $code    = Money::code();
        $results = collect();

        if ($user->hasPermission('orders.manage')) {
            $labels  = collect(OrderStatus::all())->pluck('name', 'slug');
            $results = $results->concat(Order::with('table')
                ->where(fn ($q) => $q->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)
                    ->orWhereHas('table', fn ($t) => $t->where('table_no', 'like', $like)))
                ->latest('id')->limit(self::LIMIT)->get()
                ->map(fn (Order $o) => [
                    'group' => 'Orders', 'icon' => 'bi-receipt', 'title' => $o->order_no,
                    'sub'   => collect([$o->table?->table_no ?? $o->order_type_label, $o->customer_name, $labels[$o->status] ?? $o->status, Money::format($o->grand_total, $code)])->filter()->implode(' · '),
                    'url'   => route('admin.order.index', ['search' => $o->order_no]),
                ]));
        }

        if ($user->hasPermission('tables.manage')) {
            $results = $results->concat(FloorTable::with('room')->where('table_no', 'like', $like)
                ->orderBy('table_no')->limit(self::LIMIT)->get()
                ->map(fn (FloorTable $t) => [
                    'group' => 'Tables', 'icon' => 'bi-grid-3x3-gap', 'title' => $t->table_no,
                    'sub'   => collect([$t->room?->name, ucfirst($t->status)])->filter()->implode(' · '),
                    'url'   => route('admin.table.index') . '#table-' . $t->id,
                ]));
        }

        if ($user->hasPermission('menu.manage')) {
            $results = $results->concat(MenuItem::with('category')->whereHas('category')->where('name', 'like', $like)
                ->orderBy('name')->limit(self::LIMIT)->get()
                ->map(fn (MenuItem $i) => [
                    'group' => 'Menu items', 'icon' => 'bi-journal-text', 'title' => $i->name,
                    'sub'   => $i->category->name . ' · ' . Money::format($i->price, $code),
                    'url'   => route('admin.menu.index', ['search' => $i->name]),
                ]));
        }

        return response()->json(['results' => $results->values()]);
    }
}
