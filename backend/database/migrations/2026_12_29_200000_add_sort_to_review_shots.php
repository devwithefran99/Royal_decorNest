<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Staff drag the homepage screenshots into order. */
return new class extends Migration
{
    public function up(): void
    {
        // Can go below zero: a new one gets a number before all others
        Schema::table('review_shots', fn (Blueprint $table) => $table->integer('sort')->default(0));

        // Keep the order they are in now: newest first
        foreach (DB::table('review_shots')->pluck('id') as $id) {
            DB::table('review_shots')->where('id', $id)->update(['sort' => -$id]);
        }
    }

    public function down(): void
    {
        Schema::table('review_shots', fn (Blueprint $table) => $table->dropColumn('sort'));
    }
};
