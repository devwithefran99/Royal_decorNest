<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One saved delivery address per customer, used to fill in the checkout form. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('district', 50)->nullable()->after('phone');
            $table->string('area', 100)->nullable()->after('district');
            $table->string('address', 500)->nullable()->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['district', 'area', 'address']);
        });
    }
};
