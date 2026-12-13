<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders remember the VAT rate they were placed with, and order numbers are counted per restaurant.
 * Orders that already exist keep the total their customer was shown (0 % VAT).
 */
return new class extends Migration
{
    protected $connection = 'restaurant';

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('tax_percent', 5, 2)->default(0)->after('discount');
            $table->dropUnique(['order_no']);
            $table->unique(['company_id', 'order_no']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('company_id'); // the foreign key needs an index once the unique one is gone
            $table->dropUnique(['company_id', 'order_no']);
            $table->unique('order_no');
            $table->dropColumn('tax_percent');
        });
    }
};
