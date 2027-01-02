{{-- One line in the admin's product list. Tapping it opens the product. --}}
@php
    /** @var \App\Models\Product $record */
    $taka = fn (int $amount): string => '৳' . number_format($amount);
    $onOffer = $record->hasActiveDiscount();
    $price = $record->lowestPrice();
    $stock = (int) $record->variants->sum('stock');
    $isLow = $record->variants->contains(fn ($variant): bool => $variant->stock <= $variant->low_stock_at);
    $kinds = $record->variants->count();
    $today = now('Asia/Dhaka')->toDateString();

    [$stockText, $stockTone] = match (true) {
        $stock === 0 => ['Finished', 'red'],
        $isLow => ["{$stock} left", 'amber'],
        default => ["{$stock} in stock", 'green'],
    };

    $offerText = match (true) {
        $onOffer && $record->discount_ends_on !== null => 'until ' . $record->discount_ends_on->format('j M'),
        ! $onOffer && $record->discount_starts_on?->toDateString() > $today => $record->discountLabel() . ' from ' . $record->discount_starts_on->format('j M'),
        default => null,
    };
@endphp

<div @class(['rd-product', 'rd-product-off' => ! $record->is_active])>
    <div class="rd-product-photo">
        @if ($record->image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->image) }}" alt="" loading="lazy" />
        @else
            <x-filament::icon icon="heroicon-o-photo" />
        @endif
    </div>

    <div class="rd-product-info">
        <p class="rd-product-name">{{ $record->name }}</p>
        <p class="rd-product-meta">
            {{ implode(' · ', array_filter([$record->categoryRecord?->name, $record->code, $kinds > 1 ? "{$kinds} kinds" : null])) }}
        </p>
    </div>

    <div class="rd-product-price">
        <p>
            @if ($record->highestPrice() > $price)
                From
            @endif
            <strong>{{ $taka($price) }}</strong>
            @if ($onOffer)
                <s>{{ $taka($record->cheapestVariant()?->fullPrice() ?? $record->price) }}</s>
            @endif
        </p>
        @if ($onOffer || $offerText)
            <p class="rd-product-offer">{{ implode(' · ', array_filter([$onOffer ? $record->discountLabel() : null, $offerText])) }}</p>
        @endif
    </div>

    <div class="rd-product-status">
        <span class="rd-product-pill rd-product-pill-{{ $stockTone }}">{{ $stockText }}</span>
        @if (! $record->is_active)
            <span class="rd-product-pill rd-product-pill-gray">Not for sale</span>
        @endif
    </div>
</div>
