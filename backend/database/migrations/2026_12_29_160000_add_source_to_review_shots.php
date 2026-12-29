<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where the customer wrote it, for the badge on the image. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_shots', fn (Blueprint $table) => $table->string('source', 20)->nullable()->after('image'));
    }

    public function down(): void
    {
        Schema::table('review_shots', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
