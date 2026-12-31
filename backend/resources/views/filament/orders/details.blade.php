{{-- The whole order on one page: how far it is, what to pack, who gets it. The step buttons are in the page header. --}}
@php
    use App\Enums\OrderStatus;
    use App\Filament\Resources\Customers\CustomerResource;
    use App\Filament\Resources\Returns\ReturnResource;
    use App\Support\Phone;
    use Filament\Support\Facades\FilamentTimezone;
    use Illuminate\Support\Facades\Storage;

    /** @var \App\Models\Order $record */
    $record->loadMissing(['items.variant.product', 'channel', 'customer', 'admin', 'advanceAdmin', 'items.returnItems', 'returns.exchangeOrders', 'exchangeReturn.order']);
    $taka = fn (int $amount): string => '৳' . number_format($amount);
    $time = fn ($date, string $format = 'j M, g:i A'): string => $date->timezone(FilamentTimezone::get())->format($format);
    $pieces = (int) $record->items->sum('quantity');

    $steps = [
        [OrderStatus::Pending, 'heroicon-m-clock', $record->created_at],
        [OrderStatus::Confirmed, 'heroicon-m-check', $record->confirmed_at],
        [OrderStatus::Shipped, 'heroicon-m-truck', null],
        [OrderStatus::Delivered, 'heroicon-m-home', $record->delivered_at],
    ];
    $now = array_search($record->status, array_column($steps, 0), true);
@endphp

<div class="rd-od">
    <section class="rd-od-card rd-od-top">
        <div class="rd-od-top-line">
            <div class="min-w-0">
                <p class="rd-od-total">{{ $taka($record->total) }}</p>
                <p class="rd-od-muted">{{ $record->channel->name }} · {{ $time($record->created_at) }}</p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-1">
                <x-filament::badge size="lg" :color="$record->status->getColor()">{{ $record->status->getLabel() }}</x-filament::badge>
                @if ($record->isPartReturned())
                    <x-filament::badge color="danger">Part returned</x-filament::badge>
                @endif
                @if ($record->is_manual)
                    <x-filament::badge color="gray">Manual</x-filament::badge>
                @endif
            </div>
        </div>

        {{-- Cancelled and returned orders left the normal path, the badge says it all --}}
        @if ($now !== false)
            <ol class="rd-od-steps">
                @foreach ($steps as $i => [$status, $icon, $at])
                    <li @class(['rd-od-step', 'is-done' => $i <= $now, 'is-now' => $i === $now]) @if ($i === $now) aria-current="step" @endif>
                        <span class="rd-od-dot"><x-filament::icon :icon="$icon" /></span>
                        <span class="rd-od-step-name">{{ $status->getLabel() }}</span>
                        @if ($at && $i <= $now)
                            <span class="rd-od-step-time">{{ $time($at, 'j M') }}<br />{{ $time($at, 'g:i A') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($record->returns->isEmpty() && $record->advance > 0 && in_array($record->status, [OrderStatus::Cancelled, OrderStatus::Returned], true))
        <section class="rd-od-note rd-od-warning">
            <x-filament::icon icon="heroicon-m-exclamation-triangle" />
            <p><strong>Advance {{ $taka($record->advance) }} was received.</strong> Check if it must be given back.</p>
        </section>
    @endif

    @if ($record->status === OrderStatus::Pending && ($past = $record->pastDeliveries()))
        <section @class(['rd-od-note', 'rd-od-warning' => $past['risky']])>
            <x-filament::icon :icon="$past['risky'] ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-clock'" />
            <p><strong>{{ $past['text'] }}.</strong> {{ $past['risky'] ? 'Think about asking for the delivery charge in advance.' : '' }}</p>
        </section>
    @endif

    @include('filament.orders.courier')

    @if ($record->returns->isNotEmpty() || $record->exchangeReturn)
        <section class="rd-od-card">
            <h2 class="rd-od-heading">Returns</h2>
            @if ($record->exchangeReturn)
                <a href="{{ ReturnResource::getUrl('view', ['record' => $record->exchangeReturn]) }}" class="rd-tk-order mb-2">
                    <span>Exchange for <strong>{{ $record->exchangeReturn->order->number }}</strong></span>
                </a>
            @endif
            @foreach ($record->returns as $return)
                <a href="{{ ReturnResource::getUrl('view', ['record' => $return]) }}" class="rd-tk-order mb-2">
                    <span>{{ $return->reason->getLabel() }} · {{ $time($return->created_at, 'j M') }}</span>
                    <x-filament::badge :color="$return->waitsForReplacement() ? 'warning' : 'success'">{{ $return->waitsForReplacement() ? 'Send exchange' : 'Done' }}</x-filament::badge>
                </a>
            @endforeach
        </section>
    @endif

    @if (filled($record->note))
        <section class="rd-od-note">
            <x-filament::icon icon="heroicon-m-chat-bubble-left-ellipsis" />
            <p><strong>Note:</strong> {{ $record->note }}</p>
        </section>
    @endif

    <section class="rd-od-card rd-od-products">
        <h2 class="rd-od-heading">Products <span>{{ $pieces }} {{ $pieces === 1 ? 'piece' : 'pieces' }}</span></h2>

        <ul>
            @foreach ($record->items as $item)
                @php($image = $item->variant?->product?->image)
                <li class="rd-od-item">
                    <div class="rd-order-photo rd-od-photo">
                        @if ($image)
                            <a href="{{ Storage::disk('public')->url($image) }}" target="_blank" aria-label="Open the photo of {{ $item->product_name }}">
                                <img src="{{ Storage::disk('public')->url($image) }}" alt="" loading="lazy" />
                            </a>
                        @else
                            <x-filament::icon icon="heroicon-o-photo" />
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="rd-od-name">{{ $item->product_name }}</p>
                        @if ($item->variant_name !== 'Standard')
                            <p class="rd-od-variant">{{ $item->variant_name }}</p>
                        @endif
                        <div class="rd-od-line">
                            <p><span class="rd-od-qty">× {{ $item->quantity }}</span> <span class="rd-od-muted">{{ $taka($item->unit_price) }} each</span></p>
                            <strong>{{ $taka($item->lineTotal()) }}</strong>
                        </div>
                        @if ($back = $item->quantity - $item->notReturned())
                            <p class="rd-od-muted">{{ $back }} came back</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <dl class="rd-od-sums">
            <div><dt>Subtotal</dt><dd>{{ $taka($record->subtotal) }}</dd></div>
            @if ($record->delivery_charge > 0)
                <div><dt>Delivery{{ isset(\App\Services\OrderService::ZONES[$record->zone]) ? ' (' . \App\Services\OrderService::ZONES[$record->zone] . ')' : '' }}</dt><dd>{{ $taka($record->delivery_charge) }}</dd></div>
            @endif
            @if ($record->discount > 0)
                <div><dt>{{ $record->coupon_code ? "Coupon {$record->coupon_code}" : 'Discount' }}</dt><dd>−{{ $taka($record->discount) }}</dd></div>
            @endif
            <div class="rd-od-sum-total"><dt>Total</dt><dd>{{ $taka($record->total) }}</dd></div>
            @if ($record->isPartReturned())
                <div><dt>Came back</dt><dd>−{{ $taka($record->returnedValue()) }}</dd></div>
            @endif
            @if ($record->exchange_credit > 0)
                <div><dt>Paid on the first order</dt><dd>−{{ $taka($record->exchange_credit) }}</dd></div>
            @endif
            @if ($record->advance > 0)
                <div><dt>Advance</dt><dd>−{{ $taka($record->advance) }}</dd></div>
            @endif
            @if ($record->advance > 0 || $record->exchange_credit > 0 || $record->isPartReturned())
                @if ($now !== false)
                    <div class="rd-od-sum-total"><dt>{{ $record->status === OrderStatus::Delivered ? 'Collected on delivery' : 'Collect on delivery' }}</dt><dd>{{ $taka($record->toCollect()) }}</dd></div>
                @endif
            @endif
        </dl>

        @if ($record->advance > 0)
            <p class="rd-od-by">
                Advance: {{ implode(' · ', array_filter([$record->advance_method?->getLabel(), $record->advance_trx, $record->advance_at ? $time($record->advance_at) : null, $record->advanceAdmin?->name])) }}
            </p>
        @endif
    </section>

    <section class="rd-od-card rd-od-customer">
        <h2 class="rd-od-heading">Customer</h2>

        <p class="rd-od-name">
            @if ($record->customer)
                <a href="{{ CustomerResource::getUrl('view', ['record' => $record->customer]) }}" class="underline decoration-dotted underline-offset-4">{{ $record->customer_name }}</a>
            @else
                {{ $record->customer_name ?: 'Walk-in customer' }}
            @endif
        </p>

        @if (filled($record->customer_phone))
            <div class="rd-od-copy-line">
                <p class="rd-od-phone">{{ Phone::format($record->customer_phone) }}</p>
                @include('filament.orders.copy', ['text' => $record->customer_phone, 'label' => 'Copy number'])
            </div>
            <div class="rd-od-contact">
                <x-filament::button tag="a" :href="'tel:' . $record->customer_phone" icon="heroicon-m-phone" color="gray">Call</x-filament::button>
                <x-filament::button tag="a" :href="'https://wa.me/' . Phone::toInternational($record->customer_phone)" target="_blank" icon="heroicon-m-chat-bubble-left-right" color="success" outlined>WhatsApp</x-filament::button>
            </div>
        @endif

        @if (filled($record->address))
            <div class="rd-od-address">
                <p class="rd-od-label">Delivery address</p>
                <div class="rd-od-copy-line">
                    <p>{{ $record->address }}</p>
                    @include('filament.orders.copy', ['text' => $record->address, 'label' => 'Copy address'])
                </div>
            </div>
        @endif

        @include('filament.tickets.of-order', ['order' => $record])

        <p class="rd-od-by">
            {{ $record->is_manual ? 'Entered by ' . ($record->admin?->name ?? 'staff') : 'Ordered by the customer' }}
        </p>
    </section>
</div>
