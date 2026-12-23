<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One shared stock for every place we sell (Facebook pages, the shop, the website).
 * Stock is counted per colour/size; every change is also written to stock_movements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_channels', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 20); // page, shop, website
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('sales_channels')->insert([
            ['name' => 'Shop', 'type' => 'shop', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Website', 'type' => 'website', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 50)->nullable()->unique();
            $table->string('category', 50)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('sale_price')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Empty text, not null, so the unique index also catches duplicates without a colour or size
            $table->string('color', 50)->default('');
            $table->string('size', 50)->default('');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('low_stock_at')->default(2);
            $table->timestamps();
            $table->unique(['product_id', 'color', 'size']);
            $table->index('stock');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('sales_channel_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_manual')->default(false);
            $table->string('status', 20);
            // Copied from the customer, so later profile changes do not rewrite old orders
            $table->string('customer_name', 100)->nullable();
            $table->string('customer_phone', 20)->nullable()->index();
            $table->string('address', 700)->nullable();
            $table->string('zone', 10)->nullable(); // inside, outside
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('delivery_charge')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->string('note', 500)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 150);
            $table->string('variant_name', 110);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('change');
            $table->unsignedInteger('balance_after');
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            // Added by staff with an order: no password, so no website sign-in
            $table->boolean('is_manual')->default(false)->after('id');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('sales_channels');
        // `password` stays nullable: manual customers have none
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('is_manual'));
    }
};
