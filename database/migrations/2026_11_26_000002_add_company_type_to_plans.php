<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Common database (companies, domains, billing, sessions...): the default "mysql" connection.
    protected $connection = 'mysql';

    /**
     * Plans per company type: restaurants and shops each choose from their own plans
     * (same prepaid balance, trial, top-up and Refer & Earn engine: App\Billing).
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('company_type', 20)->default('restaurant')->after('id')->index();
        });

        // Shop plans: every shop section and the online store on all plans; plans differ in limits.
        $now = now();
        foreach ([
            ['Starter',      'shop-starter',      'bi-flower2',        '#0e7c4a', 299,  30, 50,   2,    100,   1],
            ['Business',     'shop-business',     'bi-rocket-takeoff', '#1f5fbf', 999,  30, 500,  5,    1000,  2],
            ['Professional', 'shop-professional', 'bi-gem',            '#7b1fa2', 2499, 30, 5000, 15,   10000, 3],
            ['Enterprise',   'shop-enterprise',   'bi-award',          '#caa325', 4999, 0,  null, null, null,  4],
        ] as [$name, $slug, $icon, $color, $price, $trial, $items, $staff, $customers, $order]) {
            DB::table('plans')->updateOrInsert(['slug' => $slug], [
                'company_type' => 'shop', 'name' => $name, 'icon' => $icon, 'color' => $color,
                'monthly_price' => $price, 'trial_days' => $trial,
                'item_limit' => $items, 'staff_limit' => $staff, 'customer_limit' => $customers,
                'features' => null, 'sort_order' => $order, 'is_active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('plans')->where('company_type', 'shop')->whereNotIn('id', DB::table('subscriptions')->select('plan_id'))->delete();
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('company_type'));
    }
};
