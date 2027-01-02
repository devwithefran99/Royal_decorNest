<?php

namespace App\Filament\Resources\Products\Pages;

use App\Models\Product;
use App\Support\VariantLines;
use Illuminate\Support\Facades\Storage;

/** Turns the short form into a product with its variants: the photos, the cards and the price of each size. */
trait SavesKinds
{
    private ?int $lowStockAt = null;

    /** @var array<array<string, mixed>> */
    private array $cards = [];

    /** @var array<string, array{price?: int|string|null, buy_price?: int|string|null}> by size */
    private array $sizePrices = [];

    /** The product and its stock are saved together, or not at all. */
    public function hasDatabaseTransactions(): bool
    {
        return true;
    }

    private function takeKinds(array $data, ?Product $product = null): array
    {
        $this->lowStockAt = filled($data['low_stock_at'] ?? null) ? (int) $data['low_stock_at'] : null;
        // Nothing to choose: the cards are not on the form, only a number of pieces
        $this->cards = $data['cards'] ?? [VariantLines::card(sizes: [VariantLines::row('', $product?->variants()->value('id'), null, $data['pieces'] ?? null)], photo: null)];
        $this->sizePrices = array_column($data['size_prices'] ?? [], null, 'size');

        // With choices there is only a main photo; extra ones from before stay saved, but out of sight
        if (array_key_exists('photos', $data)) {
            $data['gallery'] = array_slice(array_values($data['photos'] ?? []), 1);
        }
        $main = $data['main_photo'] ?? array_values($data['photos'] ?? [])[0] ?? null;
        // Lists and Facebook need one photo for the whole product
        $kinds = collect($this->cards)->pluck('photo')->filter();
        // The same picture chosen as main photo and for a design is shown once
        $data['image'] = $main ? $kinds->first(fn (string $photo): bool => $this->isSamePicture($photo, $main), $main) : $kinds->first();

        return array_diff_key($data, array_flip(['low_stock_at', 'cards', 'pieces', 'has_choices', 'size_prices', 'photos', 'main_photo', 'colors', 'sizes']));
    }

    private function isSamePicture(string $one, string $other): bool
    {
        $disk = Storage::disk('public');

        return $one === $other || ($disk->exists($one) && $disk->exists($other) && $disk->checksum($one) === $disk->checksum($other));
    }

    private function saveKinds(): void
    {
        $product = $this->getRecord();
        $saved = $product->variants()->orderBy('id')->get()->keyBy('id');
        $seesBuyPrice = (bool) auth('admin')->user()?->isSuperAdmin();
        $lines = [];

        foreach ($this->cards as $card) {
            foreach ($card['sizes'] as $row) {
                $variant = $saved->get((int) ($row['id'] ?? 0));

                // An empty size is one this design does not come in
                if (! $variant && blank($row['pieces'] ?? null) && filled($row['size'])) {
                    continue;
                }
                $typed = $this->sizePrices[$row['size']] ?? [];
                $lines[] = [$variant ?? $product->variants()->make(['opening_stock' => (int) ($row['pieces'] ?? 0)]), [
                    'design' => $card['design'] ?? '',
                    'color' => $card['color'] ?? '',
                    'size' => $row['size'] ?? '',
                    'image' => $card['photo'] ?? null,
                    'price' => filled($typed['price'] ?? null) ? (int) $typed['price'] : null,
                    // Other staff do not see it, so their saving leaves it; a new line gets the one of its size
                    'buy_price' => $seesBuyPrice
                        ? (filled($typed['buy_price'] ?? null) ? (int) $typed['buy_price'] : null)
                        : $variant?->buy_price ?? $saved->where('size', $row['size'] ?? '')->whereNotNull('buy_price')->first()?->buy_price,
                    ...($this->lowStockAt === null ? [] : ['low_stock_at' => $this->lowStockAt]),
                ]];
            }
        }

        // Two saved lines can swap names, and no two may have the same one even for a moment
        foreach ($lines as [$variant, $values]) {
            if ($variant->exists && $variant->fill($values)->isDirty(['design', 'color', 'size'])) {
                $variant->update(['design' => "~{$variant->id}"]);
            }
        }
        foreach ($lines as [$variant, $values]) {
            $variant->fill($values)->save();
        }
        $product->unsetRelation('variants');
    }
}
