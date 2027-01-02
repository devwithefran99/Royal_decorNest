<?php

namespace Tests\Unit;

use App\Support\VariantLines;
use PHPUnit\Framework\TestCase;

class VariantLinesTest extends TestCase
{
    /** @return array<string> "Design 1/Gold: Small=5 Big=" */
    private function read(array $cards): array
    {
        return array_values(array_map(fn (array $card): string => "{$card['design']}/{$card['color']}: ".implode(' ', array_map(
            fn (array $row): string => "{$row['size']}=".($row['id'] ? 'saved' : $row['pieces']), $card['sizes'],
        )), $cards));
    }

    private function card(string $color = '', mixed $pieces = null, string $design = '', ?int $id = null): array
    {
        return VariantLines::card($design, $color, [VariantLines::row(id: $id, pieces: $pieces)]);
    }

    public function test_every_colour_gets_a_card_and_the_first_keeps_what_was_typed(): void
    {
        $cards = VariantLines::sync(['a' => $this->card(pieces: 5)], [], ['Gold'], []);
        $this->assertSame(['/Gold: =5'], $this->read($cards));
        $this->assertSame(['/Gold: =5', '/Red: ='], $this->read(VariantLines::sync($cards, [], ['Gold', 'Red'], [])));
    }

    public function test_sizes_are_rows_on_every_card(): void
    {
        $cards = VariantLines::sync(['a' => $this->card('Gold', 5), 'b' => $this->card('Red', 2)], [], ['Gold', 'Red'], ['Small', 'Big']);
        $this->assertSame(['/Gold: Small=5 Big=', '/Red: Small=2 Big='], $this->read($cards));

        $this->assertSame(['/Gold: Small=5', '/Red: Small=2', '/Blue: Small='], $this->read(VariantLines::sync($cards, [], ['Gold', 'Red', 'Blue'], ['Small'])));
        $this->assertSame(['/Gold: =5', '/Red: =2'], $this->read(VariantLines::sync($cards, [], ['Gold', 'Red'], [])));
    }

    public function test_designs_come_in_every_colour(): void
    {
        $cards = VariantLines::sync(['a' => $this->card('Gold', 4), 'b' => $this->card('Red', 1)], ['A', 'B'], ['Gold', 'Red'], []);
        $this->assertSame(['A/Gold: =4', 'A/Red: =1', 'B/Gold: =', 'B/Red: ='], $this->read($cards));
    }

    public function test_taking_everything_away_leaves_one_card(): void
    {
        $cards = ['a' => $this->card('Gold', 5), 'b' => $this->card('Red', 2)];
        $this->assertSame(['/Red: =2'], $this->read(VariantLines::sync($cards, [], ['Red'], [])));
        $this->assertSame(['/: =5'], $this->read($cards = VariantLines::sync($cards, [], [], [])));
        $this->assertFalse(VariantLines::hasKinds($cards));
    }

    public function test_saved_ones_always_stay(): void
    {
        $cards = ['a' => $this->card('Gold', id: 1), 'b' => $this->card('Red', id: 2), 'c' => $this->card('Blue', 3)];

        $this->assertSame(['a', 'b', 'c'], array_keys(VariantLines::sync($cards, [], ['Gold', 'Blue'], [])));
        $this->assertSame(['/Gold: =saved', '/Red: =saved'], $this->read(VariantLines::sync($cards, [], [], [])));

        // Also a size
        $cards = VariantLines::sync($cards, [], ['Gold', 'Red'], ['Small', 'Big']);
        $this->assertSame(['/Gold: Small=saved', '/Red: Small=saved'], $this->read(VariantLines::sync($cards, [], ['Gold', 'Red'], [])));
    }

    public function test_new_designs_get_names_that_are_free(): void
    {
        $this->assertSame(['Design 1', 'Design 3'], VariantLines::newDesigns([$this->card(design: 'Flower'), $this->card(design: 'Design 2')], 2));
    }
}
