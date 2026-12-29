<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** An image of a customer's review, in the moving row on the home page. A new one comes first, until staff drag it. */
class ReviewShot extends Model
{
    /** Where the customer wrote it. The website shows it as a badge on the image. */
    public const SOURCES = ['facebook' => 'Facebook', 'messenger' => 'Messenger', 'whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok'];

    protected $fillable = ['image', 'source', 'sort'];

    protected static function booted(): void
    {
        static::creating(function (ReviewShot $shot): void {
            $shot->sort ??= (int) self::min('sort') - 1;
        });

        // Images no longer used
        static::updated(function (ReviewShot $shot): void {
            if ($shot->isDirty('image')) {
                Storage::disk('public')->delete($shot->getOriginal('image'));
            }
        });
        static::deleted(fn (ReviewShot $shot) => Storage::disk('public')->delete($shot->image));
    }

    /** @return Collection<int, array{image: string, source: ?string}> */
    public static function forWebsite(): Collection
    {
        return self::orderBy('sort')->latest('id')->get()->toBase()->map(fn (ReviewShot $shot): array => [
            'image' => "/storage/{$shot->image}",
            'source' => $shot->source,
        ]);
    }
}
