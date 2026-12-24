<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** One choice instead of "featured" plus "added lately", so a product is never in both rows of the home page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('home_section', 20)->nullable()->after('is_featured'); // best_seller, new_arrival
        });

        DB::table('products')->where('is_featured', true)->update(['home_section' => 'best_seller']);
        // Were shown as new because of their date
        DB::table('products')->where('is_featured', false)->where('created_at', '>', now()->subDays(30))->update(['home_section' => 'new_arrival']);

        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('is_featured'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->boolean('is_featured')->default(false)->after('is_active'));
        DB::table('products')->where('home_section', 'best_seller')->update(['is_featured' => true]);
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('home_section'));
    }
};
