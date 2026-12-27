<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class UniqueSlug
{
    /** "Wall Clocks" gives wall-clocks, then wall-clocks-2… At most 50 letters. */
    public static function make(string $name, string $fallback, Builder $taken): string
    {
        $base = rtrim(Str::substr(Str::slug($name), 0, 45), '-') ?: $fallback;
        $slug = $base;

        for ($n = 2; $taken->clone()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
