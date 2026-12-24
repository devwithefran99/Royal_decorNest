<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** What the website needs to show products and send its orders. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug', 180)->nullable()->unique()->after('name');
            $table->string('subcategory', 50)->nullable()->after('category');
            $table->text('description')->nullable()->after('subcategory');
            $table->json('gallery')->nullable()->after('image'); // extra photos, `image` stays the main one
            $table->boolean('is_featured')->default(false)->after('is_active');
        });

        foreach (DB::table('products')->orderBy('id')->get(['id', 'name', 'code']) as $product) {
            $slug = Str::slug($product->name);
            $code = Str::lower($product->code ?: "p{$product->id}");

            if ($slug === '' || DB::table('products')->where('slug', $slug)->exists()) {
                $slug = ltrim(Str::slug("{$slug} {$code}"), '-');
            }
            DB::table('products')->where('id', $product->id)->update(['slug' => $slug]);
        }

        Schema::table('orders', function (Blueprint $table) {
            // Made by the browser for one checkout, so sending it twice still gives one order
            $table->uuid('checkout_key')->nullable()->unique()->after('number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_key']);
            $table->dropColumn('checkout_key');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'subcategory', 'description', 'gallery', 'is_featured']);
        });
    }
};
