<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A deleted product leaves the shop and the lists, but old orders and reports still need it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
