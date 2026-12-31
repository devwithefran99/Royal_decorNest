{{-- The Steadfast parcel on the order's page. --}}
@php
    use App\Enums\CourierStatus;
    use App\Enums\OrderStatus;

    $shipped = $record->status === OrderStatus::Shipped;
    $back = $shipped && in_array($record->courierState(), CourierStatus::comingBack(), true);
@endphp

@if ($record->isBeingSent())
    <section class="rd-od-note rd-od-warning">
        <x-filament::icon icon="heroicon-m-exclamation-triangle" />
        <p><strong>Not sure if Steadfast has this parcel.</strong> Do not send it by hand. It is checked again within about an hour, or use “Check now”.</p>
    </section>
@elseif ($record->courier_error && $record->status === OrderStatus::Confirmed)
    <section class="rd-od-note rd-od-warning">
        <x-filament::icon icon="heroicon-m-exclamation-triangle" />
        <p><strong>Not sent to Steadfast.</strong> {{ $record->courier_error }}</p>
    </section>
@endif

@if ($back)
    <section class="rd-od-note rd-od-warning">
        <x-filament::icon icon="heroicon-m-arrow-uturn-left" />
        <p><strong>{{ $record->courierState() === CourierStatus::Cancelled ? 'The customer did not take this parcel.' : 'The customer kept only a part.' }}</strong> When it is back in the shop, tap “Return / exchange” and write what came.</p>
    </section>
@endif

@if ($shipped && $record->isWithCourier() && $record->courier_cod !== null && $record->courier_cod !== $record->toCollect())
    <section class="rd-od-note rd-od-warning">
        <x-filament::icon icon="heroicon-m-banknotes" />
        <p><strong>The rider will still ask for {{ $taka($record->courier_cod) }}, not {{ $taka($record->toCollect()) }}.</strong> Change the amount in Steadfast's own panel too.</p>
    </section>
@endif

@if ($record->isWithCourier())
    <section class="rd-od-card">
        <div class="rd-od-top-line">
            <h2 class="rd-od-heading">Steadfast</h2>
            <x-filament::badge :color="$record->courierState()?->getColor() ?? 'gray'">{{ $record->courierLabel() }}</x-filament::badge>
        </div>
        <dl class="rd-od-sums">
            @if ($record->courier_id)
                <div><dt>Parcel ID</dt><dd>{{ $record->courier_id }}</dd></div>
            @endif
            @if ($record->courier_code)
                <div><dt>Tracking code</dt><dd>{{ $record->courier_code }}</dd></div>
            @endif
            <div><dt>Rider collects</dt><dd>{{ $taka((int) $record->courier_cod) }}</dd></div>
            @if ($record->courierPayment)
                <div class="rd-od-sum-total"><dt>{{ $record->courierPayment->paid_at ? 'Paid by Steadfast, ' . $time($record->courierPayment->paid_at, 'j M') : 'In a payment not finished yet' }}</dt><dd>{{ $taka((int) $record->courier_paid) }}</dd></div>
            @endif
        </dl>
        <p class="rd-od-by">Sent {{ $time($record->courier_claimed_at) }}{{ $record->courier_checked_at ? ' · Checked ' . $time($record->courier_checked_at) : '' }}</p>
    </section>
@endif
