<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Categories move from the code to the admin. Products keep pointing to them by slug. */
return new class extends Migration
{
    /** The ones that were in the code: slug => [name, tagline, icon, types]. */
    private const START = [
        'home-decor' => ['Home Decor', 'Vases, lamps & statement pieces', 'lamp', [
            'table-lamp' => 'Table Lamp',
            'candle-stand' => 'Candle Stand',
            'vase' => 'Vases',
            'wall-decor' => 'Wall Decor',
            'showpiece' => 'Showpieces',
        ]],
        'kitchen' => ['Kitchen Delights', 'Jars, serveware & dining', 'pot', [
            'cooker' => 'Cooker',
            'spoon' => 'Spoon & Cutlery',
            'blender' => 'Blender',
            'masala-jar' => 'Masala Jar',
            'serveware' => 'Dinner & Serveware',
        ]],
        'gifts' => ['Gifts', 'Thoughtful, beautifully boxed', 'gift', [
            'gift-hamper' => 'Gift Hamper',
            'scented-candle' => 'Scented Candles',
            'couple-gift' => 'Couple Gifts',
            'home-gift' => 'Home Gifts',
            'corporate-gift' => 'Corporate Gifts',
        ]],
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique(); // same length as products.category
            $table->string('name', 50);
            $table->string('tagline', 100)->nullable();
            $table->string('icon', 20)->default('sparkles');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 50);
            $table->string('name', 50);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['category_id', 'slug']);
        });

        $times = ['created_at' => now(), 'updated_at' => now()];
        $sort = 0;

        foreach (self::START as $slug => [$name, $tagline, $icon, $types]) {
            $id = DB::table('categories')->insertGetId(['slug' => $slug, 'name' => $name, 'tagline' => $tagline, 'icon' => $icon, 'sort' => ++$sort, ...$times]);
            $typeSort = 0;

            foreach ($types as $typeSlug => $typeName) {
                DB::table('subcategories')->insert(['category_id' => $id, 'slug' => $typeSlug, 'name' => $typeName, 'sort' => ++$typeSort, ...$times]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subcategories');
        Schema::dropIfExists('categories');
    }
};
