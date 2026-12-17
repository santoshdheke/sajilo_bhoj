<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Once an order is accepted, the Kitchen Display splits it into one task per dish line, because the cook
 * makes the dishes one by one. kitchen_status is the board column (a kitchen_columns slug) a dish is in.
 * Null means the dish just follows its order (the order is still in the first column, or it predates this).
 * The order itself follows its slowest dish (Modules\Restaurant\Support\KitchenFlow).
 */
return new class extends Migration
{
    protected $connection = 'restaurant';

    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('kitchen_status')->nullable()->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['kitchen_status']);
            $table->dropColumn('kitchen_status');
        });
    }
};
