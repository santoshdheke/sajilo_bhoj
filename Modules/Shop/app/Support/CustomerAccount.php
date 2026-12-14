<?php

namespace Modules\Shop\Support;

use Illuminate\Support\Facades\DB;
use Modules\Shop\Models\Customer;
use Modules\Shop\Models\CustomerTransaction;
use Modules\Shop\Models\Order;

/**
 * A customer's credit (udhar) account. Balance below 0 = owes the shop, above 0 = advance.
 * Every change is a ledger row, and what the customer has paid is applied to their oldest
 * credit orders, so each order's "Due" agrees with the balance.
 */
class CustomerAccount
{
    /** Change the balance, write the ledger row and update the customer's credit orders. */
    public static function post(int $customerId, string $type, float $amount, string $description, ?int $orderId = null, ?string $reference = null): Customer
    {
        return DB::connection('shop')->transaction(function () use ($customerId, $type, $amount, $description, $orderId, $reference) {
            $customer = Customer::lockForUpdate()->findOrFail($customerId);
            $customer->balance = round((float) $customer->balance + $amount, 2);
            $customer->save();

            CustomerTransaction::create([
                'customer_id'   => $customer->id,
                'order_id'      => $orderId,
                'type'          => $type,
                'amount'        => $amount,
                'balance_after' => $customer->balance,
                'description'   => $description,
                'reference'     => $reference,
            ]);
            self::settleOrders($customer);

            return $customer;
        });
    }

    /**
     * Cancel an order: take its credit off the customer's account, and give back what was paid,
     * either in cash or as an advance on the account.
     */
    public static function cancelOrder(Order $order, bool $keepAsAdvance): Order
    {
        return DB::connection('shop')->transaction(function () use ($order, $keepAsAdvance) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->order_status === 'cancelled') {
                return $order;
            }

            $received      = $order->received_amount;
            $accountPaid   = (float) $order->account_paid;
            $keepAsAdvance = $keepAsAdvance && $order->customer_id && $received > 0;

            // First, so the payments below are not applied to this order again.
            $order->update([
                'order_status'    => 'cancelled',
                'payment_status'  => $received > 0 ? 'refunded' : ($order->payment_status === 'credit' ? 'pending' : $order->payment_status),
                'refunded_amount' => $received,
                'refund_method'   => $received > 0 ? ($keepAsAdvance ? 'account' : 'cash') : null,
            ]);

            if ($order->customer_id) {
                $charged = -(float) CustomerTransaction::where('order_id', $order->id)->where('type', 'credit')->sum('amount');
                $number  = $order->order_number_format;

                // Refund first: posting the credit back would otherwise pay other orders with money being returned.
                if (! $keepAsAdvance && $accountPaid > 0) {
                    self::post($order->customer_id, 'refund', -$accountPaid, "Payment returned for cancelled {$number}", $order->id);
                }
                if ($charged > 0) {
                    self::post($order->customer_id, 'adjustment', $charged, "Credit removed: {$number} cancelled", $order->id);
                }
                if ($keepAsAdvance && $received - $accountPaid > 0) {
                    self::post($order->customer_id, 'adjustment', round($received - $accountPaid, 2), "Paid for cancelled {$number}, kept as advance", $order->id);
                }
            }

            return $order;
        });
    }

    /**
     * Apply what has been paid to the oldest credit orders: whatever their dues add up to
     * beyond the customer's debt has already been paid.
     */
    private static function settleOrders(Customer $customer): void
    {
        $orders = Order::where('customer_id', $customer->id)->where('payment_status', 'credit')
            ->where('order_status', '!=', 'cancelled')->orderBy('id')->lockForUpdate()->get();
        $paid = round($orders->sum('due_amount') - $customer->udhar_amount, 2);

        foreach ($orders as $order) {
            if ($paid <= 0) {
                break;
            }
            $part = min($paid, $order->due_amount);
            $paid = round($paid - $part, 2);

            $order->paid_amount  = round((float) $order->paid_amount + $part, 2);
            $order->account_paid = round((float) $order->account_paid + $part, 2);
            if ($order->due_amount <= 0) {
                $order->payment_status = 'paid';
                $order->paid_at        = now();
            }
            $order->save();
        }
    }
}
