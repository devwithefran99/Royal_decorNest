<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money Steadfast paid the shop, and which of our orders it was for. Nothing about the customers in it is kept. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_id', 50)->unique(); // Steadfast's own
            // received = collected - charges - bills
            $table->unsignedInteger('collected');
            $table->integer('charges');
            $table->integer('bills');
            $table->integer('received');
            $table->unsignedInteger('parcels'); // also those sent outside this admin
            $table->timestamp('made_at')->index();
            $table->timestamp('paid_at')->nullable(); // empty while Steadfast is still working on it
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('courier_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('courier_paid')->nullable();
            $table->index('courier_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('courier_payment_id');
            $table->dropIndex(['courier_id']);
            $table->dropColumn('courier_paid');
        });
        Schema::dropIfExists('courier_payments');
    }
};
