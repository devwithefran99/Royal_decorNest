<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductActions;
use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductVariant;
use App\Support\VariantLines;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    use SavesKinds;

    protected static string $resource = ProductResource::class;

    public function getSubheading(): ?string
    {
        return $this->getRecord()->trashed() ? 'This product is deleted.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [ProductActions::restore()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $variants = $this->getRecord()->variants()->orderBy('id')->get();
        $sizes = $variants->pluck('size')->unique()->values();
        $warnings = $variants->pluck('low_stock_at')->unique();

        // The buy price is hidden on the model; only the super admin gets it back
        $seesBuyPrice = (bool) auth('admin')->user()?->isSuperAdmin();

        if ($seesBuyPrice) {
            $data['buy_price'] = $this->getRecord()->buy_price;
        }

        return [
            ...$data,
            'colors' => $variants->pluck('color')->filter(filled(...))->unique()->values()->all(),
            'sizes' => $variants->pluck('size')->filter(filled(...))->unique()->values()->all(),
            // Empty when they are not all the same; saving it empty changes none of them
            'low_stock_at' => $warnings->count() === 1 ? $warnings->first() : null,
            'photos' => array_values(array_filter([$data['image'] ?? null, ...($data['gallery'] ?? [])])),
            'main_photo' => $data['image'] ?? null,
            'has_choices' => $sizes->all() !== [''] || $variants->contains(fn (ProductVariant $variant): bool => $variant->design !== '' || $variant->color !== ''),
            'cards' => $variants->groupBy(fn (ProductVariant $variant): string => "{$variant->design}|{$variant->color}")
                ->map(fn ($same): array => VariantLines::card(
                    $same->first()->design,
                    $same->first()->color,
                    // Also the sizes it does not come in, so they can be added later
                    $sizes->map(fn (string $size): array => ($variant = $same->firstWhere('size', $size))
                        ? VariantLines::row($size, $variant->id, $variant->stock)
                        : VariantLines::row($size))->filter(fn (array $row): bool => $row['id'] || $row['size'] !== '')->all(),
                    $same->first(fn (ProductVariant $variant): bool => filled($variant->image))?->image,
                ))
                ->values()
                ->all(),
            'size_prices' => $variants->where('size', '!=', '')->groupBy('size')
                ->map(fn ($lines): array => [
                    ...$lines->first()->only(['size', 'price']),
                    ...($seesBuyPrice ? ['buy_price' => $lines->first()->buy_price] : []),
                ])
                ->values()
                ->all(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->takeKinds($data, $this->getRecord());
    }

    protected function afterSave(): void
    {
        $this->saveKinds();
    }
}
