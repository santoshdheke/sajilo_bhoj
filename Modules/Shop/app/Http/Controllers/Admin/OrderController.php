<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Order;
use Modules\Shop\Support\CustomerAccount;
use Modules\Shop\Support\Money;

/** Sales history (POS and online orders), status changes and payment verification. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::withCount('orderProducts')
            ->when($request->status, fn ($q, $s) => $q->where('order_status', $s))
            ->when($request->payment_status, fn ($q, $s) => $q->where('payment_status', $s))
            ->when($request->sale_type, fn ($q, $s) => $q->where('sale_type', $s))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('order_number', 'like', "%{$s}%")
                ->orWhere('full_name', 'like', "%{$s}%")->orWhere('phone_number', 'like', "%{$s}%")))
            ->latest()->paginate(15)->withQueryString();

        return view('shop::admin.theme_one.order.index', ['orders' => $orders, 'statuses' => Order::STATUSES]);
    }

    public function show(Order $order): View
    {
        $order->load('orderProducts.product', 'customer', 'user');

        return view('shop::admin.theme_one.order.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order, string $status): RedirectResponse
    {
        if ($order->order_status === 'cancelled') {
            return back()->with('error', 'This order is already cancelled.');
        }

        if ($status === 'cancelled') {
            $request->validate(['refund' => 'nullable|in:cash,account']);
            $order = CustomerAccount::cancelOrder($order, $request->input('refund') === 'account');
            $money = Money::format($order->refunded_amount);

            return back()->with('success', 'Order cancelled.'.match ($order->refund_method) {
                'cash'    => " Give {$money} back to the customer.",
                'account' => " {$money} is kept on the customer's account.",
                default   => '',
            });
        }

        $order->update(['order_status' => $status]);

        return back()->with('success', 'Order marked as '.$status.'.');
    }

    public function verifyPayment(Order $order): RedirectResponse
    {
        // Credit is settled by a payment on the customer's account, so the balance stays right.
        if ($order->order_status === 'cancelled' || ! in_array($order->payment_status, ['pending', 'failed'], true)) {
            return back()->with('error', "This order's payment can't be verified.");
        }

        $order->update([
            'payment_status' => 'paid',
            'paid_at'        => now(),
            'paid_amount'    => $order->grand_total,
        ]);

        return back()->with('success', 'Payment verified and marked as paid.');
    }
}
