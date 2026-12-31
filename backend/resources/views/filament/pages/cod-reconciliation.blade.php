@php
    use App\Filament\Widgets\StackedChart;

    $taka = fn (int $amount): string => ($amount < 0 ? '−' : '') . '৳' . number_format(abs($amount));
    $tiles = [
        ['Steadfast still has to pay', $taka($waitingMoney), 'Payments read: ' . ($read ?? 'not yet'), 'heroicon-o-clock', 'gold'],
        ['Waiting 7 days or more', $taka($lateMoney), $lateMoney ? 'Ask Steadfast about these' : 'Nothing is late', 'heroicon-o-exclamation-triangle', $lateMoney ? 'rose' : 'green'],
        ['Last payment', $lastPayment ? $taka($lastPayment->received) : '–', $lastPayment ? $time($lastPayment->paid_at) : 'No payments yet', 'heroicon-o-banknotes', 'green'],
    ];
@endphp

<x-filament-panels::page>
    <div class="grid grid-cols-2 gap-3 *:first:col-span-2 sm:gap-4 lg:grid-cols-3 lg:gap-6 lg:*:first:col-span-1">
        @foreach ($tiles as [$label, $value, $note, $icon, $tone])
            @include('filament.pages.tile')
        @endforeach
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
        <section class="rd-card min-w-0 p-4 sm:p-6">
            <h2 class="rd-heading font-semibold">How long the money is waiting</h2>
            <p class="rd-text mt-0.5 text-xs">Since the order was delivered, before Steadfast's charges</p>
            <ul class="mt-4 grid gap-4">
                @foreach ($ages as $age)
                    <li class="rd-bar-row">
                        <span class="rd-bar-name flex items-center gap-1.5">
                            {{ $age['label'] }}
                            @if ($age['late'] && $age['orders'])
                                <x-filament::icon icon="heroicon-m-exclamation-triangle" class="h-4 w-4 text-rose-600 dark:text-rose-400" />
                                <span class="sr-only">late</span>
                            @endif
                        </span>
                        <span class="rd-bar-value">{{ $taka($age['money']) }}</span>
                        <span class="rd-bar"><span style="width: {{ round($age['money'] / max(1, $ages->max('money')) * 100, 1) }}%"></span></span>
                        <span class="rd-bar-note">{{ number_format($age['orders']) }} {{ $age['orders'] === 1 ? 'order' : 'orders' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($graph->isNotEmpty())
            <div class="rd-graph min-w-0">
                @livewire(StackedChart::class, [
                    'title' => 'What Steadfast collected',
                    'note' => 'The last ' . ($graph->count() === 1 ? 'payment' : $graph->count() . ' payments') . ', also for parcels from outside this admin',
                    'money' => true,
                    'labels' => $graph->map(fn ($payment) => $time($payment->made_at, 'j M'))->all(),
                    'series' => [
                        ['label' => 'Paid to the shop', 'color' => '--rd-chart-gold', 'data' => $graph->map(fn ($payment) => max(0, $payment->received))->all()],
                        ['label' => 'Charges and bills', 'color' => '--rd-chart-way', 'data' => $graph->map(fn ($payment) => $payment->charges + $payment->bills)->all()],
                    ],
                ], key('payments-' . md5($graph->toJson())))
            </div>
        @endif
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Show">
        @foreach ($chips as $key => [$label, $count])
            <button type="button" wire:click="choose('{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}" @class(['rd-chip', 'rd-chip-on' => $show === $key])>
                {{ $label }}{{ $count === null ? '' : ' (' . number_format($count) . ')' }}
            </button>
        @endforeach
    </div>

    @if ($show !== 'payments')
        @if ($show === 'different')
            <p class="rd-text text-sm">Open an order to see what Steadfast paid. If it is wrong, ask Steadfast.</p>
        @endif
        {{ $this->table }}
    @else
        @forelse ($payments as $payment)
            <section class="rd-od-card" wire:key="payment-{{ $payment->id }}">
                <div class="rd-od-top-line">
                    <h2 class="rd-od-heading">{{ $time($payment->made_at) }}</h2>
                    <x-filament::badge :color="$payment->paid_at ? 'success' : 'warning'">{{ $payment->paid_at ? 'Paid' : 'Not finished' }}</x-filament::badge>
                </div>
                <dl class="rd-od-sums">
                    <div><dt>Collected from customers</dt><dd>{{ $taka($payment->collected) }}</dd></div>
                    <div><dt>Steadfast's charges</dt><dd>{{ $taka(-$payment->charges) }}</dd></div>
                    @if ($payment->bills)
                        <div><dt>Other bills</dt><dd>{{ $taka(-$payment->bills) }}</dd></div>
                    @endif
                    <div class="rd-od-sum-total"><dt>Paid to the shop</dt><dd>{{ $taka($payment->received) }}</dd></div>
                </dl>
                <p class="rd-od-by">{{ $payment->payment_id }} · {{ $payment->orders_count }} of {{ $payment->parcels }} parcels are from this admin, {{ $taka((int) $payment->orders_sum_courier_paid) }}</p>
            </section>
        @empty
            <div class="rd-card p-8 text-center"><p class="rd-heading font-semibold">No payments yet</p></div>
        @endforelse
    @endif
</x-filament-panels::page>
