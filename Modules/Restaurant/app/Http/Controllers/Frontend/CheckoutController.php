<?php

namespace Modules\Restaurant\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Support\Bookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index()
    {
        $tables = FloorTable::orderBy('table_no')->get(['id', 'table_no']);

        return view('restaurant::frontend.theme_one.checkout.index', compact('tables'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_type'        => 'required|in:dine_in,takeaway,delivery',
            'table_id'          => ['nullable', Bookings::tableRule()],
            'customer_name'     => 'required|string|max:100',
            'phone'             => 'nullable|string|max:20',
            'notes'             => 'nullable|string|max:500',
            'items'             => 'required|array|min:1',
            'items.*.id'        => 'required|integer',
            'items.*.name'      => 'nullable|string|max:150',
            'items.*.price'     => 'nullable|numeric|min:0',
            'items.*.qty'       => 'required|integer|min:1|max:99',
        ]);

        // Use current names and prices from the menu — never the ones sent by the browser.
        $menu  = CartController::lookup(array_column($data['items'], 'id'));
        $lines = collect($data['items'])
            ->filter(fn ($i) => $menu->has((int) $i['id']))
            ->groupBy(fn ($i) => (int) $i['id'])
            ->map(fn ($rows, $id) => [
                'menu_item_id' => $id,
                'name'         => $menu[$id]->name,
                'price'        => (float) $menu[$id]->price,
                'quantity'     => $qty = min(99, (int) $rows->sum('qty')),
                'subtotal'     => round($qty * (float) $menu[$id]->price, 2),
            ])->values();

        if ($lines->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'items' => 'The items in your cart are no longer available. Please add them again from the menu.',
            ]);
        }

        $order = DB::connection('restaurant')->transaction(function () use ($data, $lines) {
            $order = Order::create([
                'table_id'      => $data['order_type'] === 'dine_in' ? ($data['table_id'] ?? null) : null,
                'customer_id'   => auth('customer')->id(),
                'customer_name' => $data['customer_name'],
                'order_type'    => $data['order_type'],
                'notes'         => $data['notes'] ?? null,
                'status'        => 'pending',
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            $order->recalcTotals();

            // Reward 1 loyalty point per 100 currency units spent.
            if ($customer = auth('customer')->user()) {
                $customer->increment('loyalty_points', (int) floor($order->grand_total / 100));
            }

            return $order;
        });

        return redirect()
            ->route('frontend.checkout.confirmation', $order)
            ->with('success', 'Your order has been placed! Order #' . $order->order_no);
    }

    public function confirmation(Order $order)
    {
        if (auth('customer')->check() && $order->customer_id !== auth('customer')->id()) {
            abort(403);
        }

        $order->load(['items', 'table']);

        return view('restaurant::frontend.theme_one.checkout.confirmation', compact('order'));
    }
}
