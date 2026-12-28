<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** The big slides at the top of the home page move from the code to the admin. */
return new class extends Migration
{
    /** The ones that were in the code. Their photos are in database/hero-slides. */
    private const START = [
        [
            'image' => 'crystal-gold-candleholder-trio.webp',
            'name' => 'Crystal Gold Candleholder Trio',
            'tag' => 'Candleholders',
            'eyebrow' => 'New arrival · Candleholders',
            'headline' => "Crystal &\ngold glow\nfor your\ntable",
            'text' => 'A trio of crystal and gold candleholders that turns any table into a warm, glowing centrepiece.',
        ],
        [
            'image' => 'luxury-gold-crystal-candleholder-set.webp',
            'name' => 'Luxury Gold Crystal Candleholder Set',
            'tag' => 'Candleholders',
            'eyebrow' => 'Best seller · Gift ready',
            'headline' => "Luxury\nfor every\nspecial\nevening",
            'text' => 'Hand-finished gold and crystal pieces, made for dinners, festivals and gifting to the people you love.',
        ],
        [
            'image' => 'ornate-golden-lantern-trio.webp',
            'name' => 'Ornate Golden Lantern Trio',
            'tag' => 'Lanterns',
            'eyebrow' => 'Royal collection · Lanterns',
            'headline' => "Golden\nlantern light\nfor every\ncorner",
            'text' => 'Ornate golden lanterns that bring a soft, royal glow to your living room, bedroom or balcony.',
        ],
    ];

    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('name', 60);
            $table->string('tag', 20);
            $table->string('eyebrow', 50)->nullable();
            $table->string('headline', 100); // one line of the website on each line
            $table->string('text', 200)->nullable();
            $table->string('link_type', 20)->default('shop');
            $table->string('link_slug')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        foreach (self::START as $i => $slide) {
            $photo = "hero/{$slide['image']}";

            // Tests must not write to the real photo folder
            if (! app()->runningUnitTests() && ! Storage::disk('public')->exists($photo)) {
                Storage::disk('public')->put($photo, file_get_contents(database_path("hero-slides/{$slide['image']}")));
            }

            DB::table('hero_slides')->insert([...$slide, 'image' => $photo, 'sort' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
