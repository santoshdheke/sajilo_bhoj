<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'shop';

    /** Price before a discount, shown crossed out with a "-20%" badge. Never charged. */
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->decimal('old_price', 12, 2)->nullable()->after('price'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('old_price'));
    }
};
