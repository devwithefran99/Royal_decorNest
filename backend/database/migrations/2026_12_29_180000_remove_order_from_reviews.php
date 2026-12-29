<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Everyone can write a review now, without an order number. Staff check each one. */
return new class extends Migration
{
    public function up(): void
    {
        // In this order: MySQL needs the unique index as long as the foreign key is there
        Schema::table('reviews', fn (Blueprint $table) => $table->dropForeign(['order_id']));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropUnique(['order_id', 'product_id']));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn('order_id'));
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->unique(['order_id', 'product_id']);
        });
    }
};
