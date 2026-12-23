<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** `price` is the normal sell price. A discount (% or taka) replaces the typed-in sale price. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('buy_price')->nullable()->after('category');
            $table->string('discount_type', 10)->nullable()->after('price'); // percent, amount
            $table->unsignedInteger('discount_value')->nullable()->after('discount_type');
            $table->date('discount_starts_on')->nullable()->after('discount_value');
            $table->date('discount_ends_on')->nullable()->after('discount_starts_on');
        });

        DB::table('products')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price')
            ->update(['discount_type' => 'amount', 'discount_value' => DB::raw('price - sale_price')]);

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('sale_price'));

        // The buy price at the time of the order, so old profits stay right when it changes
        Schema::table('order_items', fn (Blueprint $table) => $table->unsignedInteger('buy_price')->nullable()->after('unit_price'));
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('buy_price'));
        Schema::table('products', fn (Blueprint $table) => $table->unsignedInteger('sale_price')->nullable()->after('price'));

        DB::table('products')->where('discount_type', 'amount')->update(['sale_price' => DB::raw('price - discount_value')]);
        DB::table('products')->where('discount_type', 'percent')->update(['sale_price' => DB::raw('ROUND(price * (100 - discount_value) / 100.0)')]);

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['buy_price', 'discount_type', 'discount_value', 'discount_starts_on', 'discount_ends_on']));
    }
};
