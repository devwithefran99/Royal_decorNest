<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The colours and sizes staff can choose from. Starts with the ones products already have. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // the product_variants column: color or size
            $table->string('name', 50);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        foreach (['color', 'size'] as $type) {
            $sort = 0;

            foreach (DB::table('product_variants')->where($type, '!=', '')->orderBy('id')->pluck($type)->unique() as $name) {
                $known = DB::table('product_options')->where('type', $type)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('name');

                if ($known === null) {
                    DB::table('product_options')->insert(['type' => $type, 'name' => $name, 'sort' => ++$sort, 'created_at' => now(), 'updated_at' => now()]);
                } else {
                    // "gold" and "Gold" become one
                    DB::table('product_variants')->where($type, $name)->update([$type => $known]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_options');
    }
};
