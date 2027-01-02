<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Five lamps of one colour and size can differ in design, and a bigger size can cost more. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('design', 50)->default('')->after('product_id');
            $table->unsignedInteger('price')->nullable()->after('image'); // null: the product's
            $table->unsignedInteger('buy_price')->nullable()->after('price');
        });

        // The new index first: the foreign key on product_id needs one at all times
        Schema::table('product_variants', fn (Blueprint $table) => $table->unique(['product_id', 'design', 'color', 'size']));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropUnique(['product_id', 'color', 'size']));

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('variant_name', 170)->change(); // design / colour / size
            $table->string('image')->nullable()->after('variant_name'); // as the customer saw it
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('image');
            $table->string('variant_name', 110)->change();
        });

        Schema::table('product_variants', fn (Blueprint $table) => $table->unique(['product_id', 'color', 'size']));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropUnique(['product_id', 'design', 'color', 'size']));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn(['design', 'price', 'buy_price']));
    }
};
