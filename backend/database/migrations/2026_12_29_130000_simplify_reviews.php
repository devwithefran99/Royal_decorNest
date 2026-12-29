<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Staff only upload images and approve reviews, so there is nothing else to fill in. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(['source', 'reply']));
        Schema::table('review_shots', fn (Blueprint $table) => $table->dropColumn(['source', 'is_active', 'sort']));
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('source', 20)->default('website');
            $table->string('reply', 500)->nullable();
        });
        Schema::table('review_shots', function (Blueprint $table) {
            $table->string('source', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
        });
    }
};
