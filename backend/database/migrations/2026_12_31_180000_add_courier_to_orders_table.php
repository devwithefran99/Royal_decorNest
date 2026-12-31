<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The Steadfast parcel of an order. One order is one parcel; its invoice is the order number. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Set just before the parcel is sent. Without a status, Steadfast has not answered yet.
            $table->timestamp('courier_claimed_at')->nullable()->index();
            $table->string('courier_id', 30)->nullable();
            $table->string('courier_code', 50)->nullable();
            $table->string('courier_status', 50)->nullable()->index();
            $table->unsignedInteger('courier_cod')->nullable(); // what we told Steadfast to collect
            $table->timestamp('courier_checked_at')->nullable();
            $table->string('courier_error')->nullable(); // why it was not sent
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['courier_claimed_at']);
            $table->dropIndex(['courier_status']);
            $table->dropColumn(['courier_claimed_at', 'courier_id', 'courier_code', 'courier_status', 'courier_cod', 'courier_checked_at', 'courier_error']);
        });
    }
};
