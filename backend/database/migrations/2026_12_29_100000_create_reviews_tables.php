<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Product reviews (checked by staff first) and the review screenshots on the home page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete(); // empty when staff added it
            $table->string('source', 20)->default('website');
            $table->string('status', 20)->default('pending');
            $table->string('name', 60);
            $table->unsignedTinyInteger('rating'); // 1 to 5
            $table->string('comment', 1000);
            $table->json('photos')->nullable();
            $table->string('reply', 500)->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'product_id']); // one review for each product of an order
            $table->index(['product_id', 'status']);
            $table->index('status');
        });

        Schema::create('review_shots', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('source', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_shots');
        Schema::dropIfExists('reviews');
    }
};
