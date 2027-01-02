<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The cards on the product form: one for each design and colour, with its photo and a row for each
 * size. Staff only choose those, and the cards follow. A saved row has stock history, so it never goes away.
 */
class VariantLines
{
    private const LOOK = ['design', 'color'];

    /** @param int|null $id the saved variant */
    public static function row(string $size = '', ?int $id = null, ?int $stock = null, mixed $pieces = null): array
    {
        return ['id' => $id, 'size' => $size, 'stock' => $stock, 'pieces' => $pieces];
    }

    /** @param array<array<string, mixed>>|null $sizes */
    public static function card(string $design = '', string $color = '', ?array $sizes = null, mixed $photo = []): array
    {
        return ['design' => $design, 'color' => $color, 'photo' => $photo, 'sizes' => self::keyed($sizes ?? [self::row()])];
    }

    /**
     * @param  array<string, array<string, mixed>>  $cards  as in the form
     * @param  array<string>  $designs
     * @param  array<string>  $colors
     * @param  array<string>  $sizes
     * @return array<string, array<string, mixed>>
     */
    public static function sync(array $cards, array $designs, array $colors, array $sizes): array
    {
        $cards = self::follow($cards ?: self::keyed([self::card()]), 'design', array_values($designs));
        $cards = self::follow($cards, 'color', array_values($colors));

        return self::followSizes($cards ?: self::keyed([self::card()]), array_values($sizes));
    }

    public static function isSaved(array $card): bool
    {
        return array_filter(array_column($card['sizes'] ?? [], 'id'), filled(...)) !== [];
    }

    /** The designs or colours that the cards have. @return array<string> */
    public static function values(array $cards, string $field): array
    {
        return array_values(array_unique(array_map(strval(...), array_filter(array_column($cards, $field), filled(...)))));
    }

    /** @return array<string> */
    public static function sizes(array $cards): array
    {
        return self::values(array_merge(...array_map(fn (array $card): array => array_values($card['sizes'] ?? []), array_values($cards))), 'size');
    }

    /** Is there anything to choose, or only one plain product? */
    public static function hasKinds(array $cards): bool
    {
        return self::values($cards, 'design') || self::values($cards, 'color') || self::sizes($cards);
    }

    /** "Design 1 / Gold" */
    public static function label(array $card): string
    {
        return implode(' / ', array_filter([$card['design'] ?? '', $card['color'] ?? ''], filled(...)));
    }

    /** Names for more designs: "Design 1", "Design 2"… without those already used. @return array<string> */
    public static function newDesigns(array $cards, int $count): array
    {
        $used = array_map(mb_strtolower(...), self::values($cards, 'design'));
        $names = [];

        for ($number = 1; count($names) < $count; $number++) {
            if (! in_array("design {$number}", $used, true)) {
                $names[] = "Design {$number}";
            }
        }

        return $names;
    }

    /** With keys that stay, so the form can tell the boxes apart. */
    public static function keyed(array $items): array
    {
        return collect($items)->mapWithKeys(fn (array $item): array => [(string) Str::uuid() => $item])->all();
    }

    /** @param array<string> $wanted */
    private static function follow(array $cards, string $field, array $wanted): array
    {
        $had = self::values($cards, $field);
        $hasSaved = array_filter($cards, self::isSaved(...)) !== [];

        foreach ($cards as $key => $card) {
            if (self::isSaved($card) || blank($card[$field] ?? null) || in_array((string) $card[$field], $wanted, true)) {
                continue;
            }
            // The last one was taken away: the card stays, without a design or colour
            $cards[$key][$field] = '';

            if ($wanted !== [] || $hasSaved || self::has($cards, $key)) {
                unset($cards[$key]);
            }
        }

        $new = array_values(array_diff($wanted, self::values($cards, $field)));

        // The first one chosen belongs to what was typed already
        if ($had === [] && $new !== []) {
            foreach ($cards as $key => $card) {
                $cards[$key][$field] = $new[0];
            }
            array_shift($new);
        }

        // What the cards differ in besides this field: each new value gets a card for every one
        $others = [];
        foreach ($cards ?: [self::card()] as $card) {
            $other = [...self::look($card), $field => ''];
            $others[implode('|', $other)] = $other;
        }
        $sizes = self::sizes($cards) ?: [''];

        foreach ($new as $value) {
            foreach ($others as $other) {
                $look = [...$other, $field => $value];
                $cards[(string) Str::uuid()] = self::card($look['design'], $look['color'], array_map(self::row(...), $sizes));
            }
        }

        return $cards;
    }

    /** Every card has a row for every size; the ones left empty are not made. @param array<string> $wanted */
    private static function followSizes(array $cards, array $wanted): array
    {
        $had = self::sizes($cards);

        foreach ($cards as $key => $card) {
            $rows = $card['sizes'] ?? [];

            if ($had === [] && $wanted !== []) {
                $rows = array_map(fn (array $row): array => [...$row, 'size' => $wanted[0]], $rows);
            }
            $kept = array_filter($rows, fn (array $row): bool => filled($row['id'] ?? null) || in_array((string) $row['size'], $wanted ?: [''], true));

            // The last size was taken away: what was typed stays, without a size
            if ($kept === [] && $wanted === [] && $rows !== []) {
                $kept = [array_key_first($rows) => [...reset($rows), 'size' => '']];
            }
            foreach (array_diff($wanted ?: ($kept === [] ? [''] : []), array_column($kept, 'size')) as $size) {
                $kept[(string) Str::uuid()] = self::row($size);
            }
            $cards[$key]['sizes'] = $kept;
        }

        return $cards;
    }

    /** @return array{design: string, color: string} */
    private static function look(array $card): array
    {
        return ['design' => (string) ($card['design'] ?? ''), 'color' => (string) ($card['color'] ?? '')];
    }

    /** Is there another card with the same design and colour? */
    private static function has(array $cards, string $key): bool
    {
        foreach ($cards as $otherKey => $card) {
            if ((string) $otherKey !== $key && self::look($card) === self::look($cards[$key])) {
                return true;
            }
        }

        return false;
    }
}
