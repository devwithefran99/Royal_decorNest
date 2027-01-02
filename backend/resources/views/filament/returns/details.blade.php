{{-- One return: what came back, why, and the order sent instead. Built from the order page's parts (rd-od). --}}
@php
    use App\Filament\Resources\Orders\OrderResource;
    use App\Support\Phone;
    use Filament\Support\Facades\FilamentTimezone;

    /** @var \App\Models\OrderReturn $record */
    $record->loadMissing(['order', 'admin', 'items.orderItem', 'exchangeOrders']);
    $taka = fn (int $amount): string => '৳' . number_format($amount);
    $time = fn ($date): string => $date->timezone(FilamentTimezone::get())->format('j M, g:i A');
    $order = $record->order;
    $replacement = $record->replacement();
@endphp

<div class="rd-od">
    <section class="rd-od-card">
        <div class="rd-od-top-line">
            <div class="flex flex-col items-start gap-1">
                <x-filament::badge size="lg" :color="$record->reason->getColor()">{{ $record->reason->getLabel() }}</x-filament::badge>
                <x-filament::badge color="gray">{{ $record->wants->getLabel() }}</x-filament::badge>
            </div>
            <x-filament::badge size="lg" :color="$record->waitsForReplacement() ? 'warning' : 'success'">{{ $record->waitsForReplacement() ? 'Send exchange' : 'Done' }}</x-filament::badge>
        </div>

        <dl class="rd-od-sums">
            <div><dt>Price of what came back</dt><dd>{{ $taka($record->goods_value) }}</dd></div>
            @if ($record->credit > 0)
                <div><dt>Customer paid before</dt><dd>{{ $taka($record->credit) }}</dd></div>
            @endif
            @if ($replacement?->exchange_credit)
                <div><dt>Used for {{ $replacement->number }}</dt><dd>−{{ $taka($replacement->exchange_credit) }}</dd></div>
            @endif
        </dl>
        <p class="rd-od-by">Added by {{ $record->admin?->name ?? 'staff' }}, {{ $time($record->created_at) }}</p>
    </section>

    {{-- No refunds here: staff agree with the customer what happens to the rest --}}
    @if ($record->creditLeft() > 0 && ! $record->waitsForReplacement())
        <section class="rd-od-note rd-od-warning">
            <x-filament::icon icon="heroicon-m-exclamation-triangle" />
            <p><strong>{{ $taka($record->creditLeft()) }} the customer paid before is not used.</strong> Agree with the customer what to do with it.</p>
        </section>
    @endif

    @if (filled($record->note))
        <section class="rd-od-note">
            <x-filament::icon icon="heroicon-m-chat-bubble-left-ellipsis" />
            <p><strong>Note:</strong> {{ $record->note }}</p>
        </section>
    @endif

    <section class="rd-od-card">
        <h2 class="rd-od-heading">What came back</h2>
        @foreach ($record->items as $item)
            <div class="rd-tk-note">
                @if ($photo = $item->orderItem->photo())
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="" loading="lazy" class="mb-2 h-16 w-16 rounded-lg object-cover" />
                @endif
                <p class="rd-od-name">{{ $item->orderItem->product_name }}</p>
                @if ($item->orderItem->variant_name !== 'Standard')
                    <p class="rd-od-variant">{{ $item->orderItem->variant_name }}</p>
                @endif
                <p><span class="rd-od-qty">× {{ $item->quantity }}</span>
                    <span class="rd-od-muted">{{ implode(' · ', array_filter([
                        $item->quantity > $item->damaged ? ($item->quantity - $item->damaged) . ' back in stock' : null,
                        $item->damaged ? "{$item->damaged} damaged" : null,
                    ])) }}</span></p>
            </div>
        @endforeach
    </section>

    <section class="rd-od-card">
        <h2 class="rd-od-heading">Customer</h2>
        <p class="rd-od-name">{{ $order->customer_name ?: 'Walk-in customer' }}</p>
        @if (filled($order->customer_phone))
            <div class="rd-od-copy-line">
                <p class="rd-od-phone">{{ Phone::format($order->customer_phone) }}</p>
                @include('filament.orders.copy', ['text' => $order->customer_phone, 'label' => 'Copy number'])
            </div>
            <div class="rd-od-contact">
                <x-filament::button tag="a" :href="'tel:' . $order->customer_phone" icon="heroicon-m-phone" color="gray">Call</x-filament::button>
                <x-filament::button tag="a" :href="'https://wa.me/' . Phone::toInternational($order->customer_phone)" target="_blank" icon="heroicon-m-chat-bubble-left-right" color="success" outlined>WhatsApp</x-filament::button>
            </div>
        @endif

        <div class="rd-od-address">
            @foreach ([['Order', $order], ...$record->exchangeOrders->map(fn ($sent) => ['Exchange', $sent])] as [$label, $linked])
                <a href="{{ OrderResource::getUrl('view', ['record' => $linked]) }}" class="rd-tk-order mb-2">
                    <span>{{ $label }} <strong>{{ $linked->number }}</strong> · {{ $taka($linked->total) }}</span>
                    <x-filament::badge :color="$linked->status->getColor()">{{ $linked->status->getLabel() }}</x-filament::badge>
                </a>
            @endforeach
        </div>
    </section>
</div>
