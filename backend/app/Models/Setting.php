<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One value staff can change, found by its key. */
class Setting extends Model
{
    /** The numbers on the home and About pages. An empty one is not shown. */
    public const NUMBERS = ['followers', 'products', 'rating'];

    protected $fillable = ['key', 'value'];

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => filled($value) ? trim($value) : null]);
    }

    /** @return array<string, ?string> */
    public static function numbers(): array
    {
        $saved = self::whereIn('key', array_map(fn (string $name): string => "numbers.{$name}", self::NUMBERS))->pluck('value', 'key');

        return collect(self::NUMBERS)->mapWithKeys(fn (string $name): array => [$name => $saved->get("numbers.{$name}")])->all();
    }
}
