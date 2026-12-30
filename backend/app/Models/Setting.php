<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** One value staff can change, found by its key. */
class Setting extends Model
{
    /** The numbers on the home and About pages. An empty one is not shown. */
    public const NUMBERS = ['followers', 'products', 'rating'];

    /** Photos on the home and About pages. For an empty one the website shows its own built-in photo. */
    public const PHOTOS = ['kitchen_1', 'kitchen_2', 'about_hero', 'about_story_1', 'about_story_2'];

    protected $fillable = ['key', 'value'];

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => filled($value) ? trim($value) : null]);
    }

    /** Saves the path of an uploaded photo, or null for none, and deletes the file it replaces. */
    public static function putPhoto(string $name, ?string $path): void
    {
        $disk = Storage::disk('public');
        $old = self::photos()[$name];

        if ($path === $old) {
            return;
        }
        // The browser sends the path of a photo already there. Skip one that is not ours, or that is
        // gone because someone else replaced it while this page was open.
        if ($path !== null && (! str_starts_with($path, 'sections/') || ! $disk->exists($path))) {
            return;
        }

        self::put("photos.{$name}", $path);

        if ($old !== null) {
            $disk->delete($old);
        }
    }

    /** @return array<string, ?string> */
    public static function numbers(): array
    {
        return self::group('numbers', self::NUMBERS);
    }

    /** @return array<string, ?string> Paths on the public disk */
    public static function photos(): array
    {
        return self::group('photos', self::PHOTOS);
    }

    /**
     * @param  array<string>  $names
     * @return array<string, ?string>
     */
    private static function group(string $group, array $names): array
    {
        $saved = self::whereIn('key', array_map(fn (string $name): string => "{$group}.{$name}", $names))->pluck('value', 'key');

        return collect($names)->mapWithKeys(fn (string $name): array => [$name => $saved->get("{$group}.{$name}")])->all();
    }
}
