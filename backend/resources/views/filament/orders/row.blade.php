{{-- One short line in the admin's order list. Tapping it opens the order with all details. --}}
@php
    /** @var \App\Models\Order $record */
    $item = $record->items->first();
    $more = $record->items->count() - 1;
    $image = $item?->variant?->product?->image;
    $time = $record->created_at->timezone(\Filament\Support\Facades\FilamentTimezone::get())->format('j M, g:i A');
@endphp

<div class="rd-order">
    <div class="rd-order-photo">
        @if ($image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="" loading="lazy" />
        @else
            <x-filament::icon icon="heroicon-o-photo" />
        @endif
    </div>

    <div class="rd-order-product">
        <p class="rd-order-title">{{ $item?->product_name }}</p>
        <p class="rd-order-text">
            <span class="rd-order-qty">× {{ $item?->quantity }}</span>
            @if ($item && $item->variant_name !== 'Standard')
                {{ $item->variant_name }}
            @endif
        </p>
        @if ($more > 0)
            <p class="rd-order-more">+ {{ $more }} more {{ $more === 1 ? 'product' : 'products' }}</p>
        @endif
    </div>

    <div class="rd-order-customer">
        <p class="rd-order-title">{{ $record->customer_name ?: 'Walk-in customer' }}</p>
        <p class="rd-order-text">{{ \App\Support\Phone::format($record->customer_phone) }}</p>
    </div>

    <div class="rd-order-info">
        <p><strong>{{ $record->number }}</strong> <span>{{ $record->channel->name }}</span></p>
        <p>{{ $time }}</p>
    </div>

    <div class="rd-order-total">৳{{ number_format($record->total) }}</div>

    <div class="rd-order-status">
        <x-filament::badge :color="$record->status->getColor()">{{ $record->status->getLabel() }}</x-filament::badge>
        @if ($record->isPartReturned())
            <x-filament::badge color="danger">Part returned</x-filament::badge>
        @endif
        @if ($record->status === \App\Enums\OrderStatus::Pending && ($past = $record->pastDeliveries()))
            <x-filament::badge :color="$past['risky'] ? 'danger' : 'gray'">{{ $past['text'] }}</x-filament::badge>
        @endif
        @if ($record->status === \App\Enums\OrderStatus::Shipped && $record->isWithCourier())
            <x-filament::badge :color="$record->courierState()?->getColor() ?? 'gray'">{{ $record->courierLabel() }}</x-filament::badge>
        @elseif ($record->isBeingSent())
            <x-filament::badge color="warning">Not sure if sent</x-filament::badge>
        @elseif ($record->courier_error && $record->status === \App\Enums\OrderStatus::Confirmed)
            <x-filament::badge color="danger">Not sent</x-filament::badge>
        @endif
        @if ($record->is_manual)
            <x-filament::badge color="gray">Manual</x-filament::badge>
        @endif
        @if ($record->advance > 0)
            <x-filament::badge color="success">Advance ৳{{ number_format($record->advance) }}</x-filament::badge>
        @endif
    </div>
</div>
