<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'shop';

    /** Account payments and refunds per order, and the cost price at the time of sale. */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('account_paid', 12, 2)->default(0)->after('paid_amount'); // part of paid_amount that came from the customer's account
            $table->decimal('refunded_amount', 12, 2)->default(0)->after('account_paid');
            $table->string('refund_method')->nullable()->after('refunded_amount'); // cash | account (kept as advance)
        });
        Schema::table('order_products', function (Blueprint $table) {
            $table->decimal('unit_cost', 12, 2)->nullable()->after('unit_price');
        });

        $db = DB::connection('shop');

        // Past sales: the current cost price is the best we know. It no longer changes from here on.
        $db->statement('UPDATE order_products op JOIN products p ON p.id = op.product_id SET op.unit_cost = p.cost_price');

        $customerIds = $db->table('customer_transactions')->where('type', 'credit')->distinct()->pluck('customer_id');
        foreach ($customerIds as $customerId) {
            $balance = (float) $db->table('customers')->where('id', $customerId)->value('balance');

            // Cancelled credit sales still sit on the customer's balance: take them off.
            $cancelled = $db->table('customer_transactions as t')->join('orders as o', 'o.id', '=', 't.order_id')
                ->where('t.customer_id', $customerId)->where('t.type', 'credit')->where('o.order_status', 'cancelled')
                ->get(['o.id', 'o.order_number', 'o.payment_status', 't.amount']);
            foreach ($cancelled as $row) {
                $balance = round($balance - (float) $row->amount, 2);
                $db->table('customer_transactions')->insert([
                    'customer_id' => $customerId, 'order_id' => $row->id, 'type' => 'adjustment',
                    'amount' => -(float) $row->amount, 'balance_after' => $balance,
                    'description' => 'Credit removed: ODR-'.$row->order_number.' cancelled',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $db->table('customers')->where('id', $customerId)->update(['balance' => $balance]);

            // Payments already received on the account: apply them to the oldest credit orders.
            $orders = $db->table('orders')->where('customer_id', $customerId)->where('payment_status', 'credit')
                ->where('order_status', '!=', 'cancelled')->orderBy('id')->get();
            $due  = fn ($o) => max(0, round(max(0, $o->total_amount - $o->discount) - (float) $o->paid_amount, 2));
            $paid = round($orders->sum($due) - max(0, -$balance), 2);
            foreach ($orders as $o) {
                if ($paid <= 0) break;
                $part = min($paid, $due($o));
                $paid = round($paid - $part, 2);
                $db->table('orders')->where('id', $o->id)->update([
                    'paid_amount'    => round((float) $o->paid_amount + $part, 2),
                    'account_paid'   => $part,
                    'payment_status' => $part >= $due($o) ? 'paid' : 'credit',
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['account_paid', 'refunded_amount', 'refund_method']));
        Schema::table('order_products', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
    }
};
