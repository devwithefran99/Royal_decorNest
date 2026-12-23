@php($taka = fn (int $amount) => '৳'.number_format($amount))

<div class="text-sm">
    @foreach ($record->items as $item)
        <div class="flex justify-between gap-4 border-b border-gray-950/5 pb-3 mb-3 dark:border-white/10">
            <div class="min-w-0">
                <p class="rd-heading font-semibold">{{ $item->product_name }}</p>
                <p class="rd-text">{{ $item->variant_name }}</p>
            </div>
            <div class="shrink-0 text-end tabular-nums">
                <p class="rd-heading font-semibold">{{ $taka($item->lineTotal()) }}</p>
                <p class="rd-text">{{ $item->quantity }} × {{ $taka($item->unit_price) }}</p>
            </div>
        </div>
    @endforeach

    <dl class="space-y-2 tabular-nums">
        <div class="rd-text flex justify-between"><dt>Subtotal</dt><dd>{{ $taka($record->subtotal) }}</dd></div>
        @if ($record->delivery_charge > 0)
            <div class="rd-text flex justify-between"><dt>Delivery</dt><dd>{{ $taka($record->delivery_charge) }}</dd></div>
        @endif
        @if ($record->discount > 0)
            <div class="rd-text flex justify-between"><dt>Discount</dt><dd>−{{ $taka($record->discount) }}</dd></div>
        @endif
        <div class="rd-heading flex items-center justify-between pt-1 text-lg font-bold"><dt>Total</dt><dd>{{ $taka($record->total) }}</dd></div>
    </dl>
</div>
