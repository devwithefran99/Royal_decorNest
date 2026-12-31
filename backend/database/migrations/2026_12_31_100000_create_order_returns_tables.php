<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the customer gave back to the rider, and the replacement sent for it. There are no refunds. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20);
            $table->string('wants', 20); // exchange, return
            // What the returned pieces were sold for, after their share of the order's discount
            $table->unsignedInteger('goods_value')->default(0);
            // Paid before and not used for what the customer kept, such as an advance. It pays for the replacement first.
            $table->unsignedInteger('credit')->default(0);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('damaged')->default(0); // part of the quantity
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // Set on a replacement: the return it was sent for, and how much of its credit pays for it
            $table->foreignId('exchange_return_id')->nullable()->after('advance_admin_id')->constrained('order_returns')->nullOnDelete();
            $table->unsignedInteger('exchange_credit')->default(0)->after('exchange_return_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exchange_return_id');
            $table->dropColumn('exchange_credit');
        });
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
    }
};
