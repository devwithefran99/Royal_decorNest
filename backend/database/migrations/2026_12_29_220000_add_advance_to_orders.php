<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Money a customer paid before delivery. The rider collects the rest. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('advance')->default(0)->after('total');
            $table->string('advance_method', 20)->nullable()->after('advance');
            // Not unique: a payment can move to a new order after the first one is cancelled
            $table->string('advance_trx', 50)->nullable()->index()->after('advance_method');
            $table->timestamp('advance_at')->nullable()->after('advance_trx');
            $table->foreignId('advance_admin_id')->nullable()->after('advance_at')->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('advance_admin_id');
            $table->dropIndex(['advance_trx']);
            $table->dropColumn(['advance', 'advance_method', 'advance_trx', 'advance_at']);
        });
    }
};
