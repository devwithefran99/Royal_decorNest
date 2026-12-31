@php
    use App\Filament\Widgets\StackedChart;
    use App\Services\DeliveryReport;

    $icons = [
        'taken' => 'heroicon-m-check-circle',
        'way' => 'heroicon-m-truck',
        'hold' => 'heroicon-m-pause-circle',
        'part' => 'heroicon-m-scissors',
        'back' => 'heroicon-m-arrow-uturn-left',
    ];
    $share = fn (int $parcels): float => $totals['sent'] ? round($parcels / $totals['sent'] * 100, 1) : 0;
    $tiles = array_filter([
        ['Parcels with Steadfast', number_format($now['parcels']), 'Right now', 'heroicon-o-truck', 'sky'],
        ['Riders must collect', '৳' . number_format($now['cod']), 'Right now', 'heroicon-o-banknotes', 'gold'],
        ['Delivered today', number_format($now['today']), 'Sent on any day', 'heroicon-o-check-badge', 'green'],
        $balance ? ['Steadfast balance', '৳' . number_format($balance['amount']), $balance['at'], 'heroicon-o-wallet', 'gold'] : null,
    ]);
@endphp

<x-filament-panels::page>
    <div @class(['grid grid-cols-2 gap-3 sm:gap-4 lg:gap-6', 'lg:grid-cols-4' => $balance, 'lg:grid-cols-3' => ! $balance])>
        @foreach ($tiles as [$label, $value, $note, $icon, $tone])
            @include('filament.pages.tile')
        @endforeach
    </div>

    <div class="grid gap-3">
        @include('filament.pages.period')
        @if ($period === 'custom')
            <div class="grid grid-cols-2 gap-3 sm:flex">@include('filament.pages.period-dates')</div>
        @endif
    </div>

    <div class="grid gap-4 transition-opacity lg:grid-cols-2 lg:gap-6" wire:loading.class="opacity-50" wire:target="choosePeriod, from, to, show">
        <section class="rd-card min-w-0 p-4 sm:p-6">
            <div class="flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="rd-text text-sm font-medium">Sent {{ $days }}</h2>
                    <p class="rd-heading mt-1 text-4xl font-semibold">{{ number_format($totals['sent']) }}</p>
                    <p class="rd-text text-sm">{{ $totals['sent'] === 1 ? 'parcel' : 'parcels' }}</p>
                </div>

                {{-- Parcels still on the way are in neither number --}}
                <div class="rd-ring" role="img" aria-label="Success: {{ $totals['success'] === null ? 'nothing finished yet' : $totals['success'] . '%' }}">
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <circle cx="50" cy="50" r="42" pathLength="100" />
                        @if ($totals['success'])
                            <circle cx="50" cy="50" r="42" pathLength="100" class="is-value" stroke-dasharray="{{ $totals['success'] }} 100" />
                        @endif
                    </svg>
                    <p><strong>{{ $totals['success'] === null ? '–' : $totals['success'] . '%' }}</strong><span>success</span></p>
                </div>
            </div>

            <div class="rd-split" aria-hidden="true">
                @foreach (DeliveryReport::GROUPS as $key => $label)
                    @if ($totals[$key])
                        <span @class(['is-dim' => $selected && $selected !== $key]) style="flex-grow: {{ $totals[$key] }}; background: var(--rd-chart-{{ $key }})" title="{{ $label }}: {{ number_format($totals[$key]) }}"></span>
                    @endif
                @endforeach
            </div>

            <div class="grid" role="group" aria-label="Show the orders of">
                @foreach (DeliveryReport::GROUPS as $key => $label)
                    <button type="button" wire:click="show('{{ $key }}')" aria-pressed="{{ $selected === $key ? 'true' : 'false' }}" @class(['rd-split-row', 'is-on' => $selected === $key])>
                        <x-filament::icon :icon="$icons[$key]" style="color: var(--rd-chart-{{ $key }})" />
                        <span class="rd-heading flex-1 text-left font-medium">{{ $label }}</span>
                        <span class="rd-text text-xs tabular-nums">{{ $share($totals[$key]) }}%</span>
                        <strong class="rd-heading min-w-10 text-right tabular-nums">{{ number_format($totals[$key]) }}</strong>
                    </button>
                @endforeach
            </div>
            <p class="rd-text mt-3 text-xs">Success is delivered, out of delivered and not taken. Tap a line to see its orders.</p>
        </section>

        <div class="rd-graph min-w-0">
            @livewire(StackedChart::class, [
                'title' => 'Parcels by the day they were sent',
                'note' => $oneDay ? 'The last 14 days, with ' . $days : '',
                'labels' => array_column($timeline, 'label'),
                'series' => collect(DeliveryReport::GROUPS)->map(fn ($label, $key) => ['label' => $label, 'color' => "--rd-chart-{$key}", 'data' => array_column($timeline, $key)])->values()->all(),
            ], key('parcels-' . md5(json_encode($timeline))))

            <details class="rd-card mt-3" wire:key="days-{{ md5(json_encode($timeline)) }}">
                <summary class="rd-heading cursor-pointer px-4 py-3 text-sm font-medium sm:px-5">See these numbers as a list</summary>
                <div class="max-h-96 overflow-auto px-4 pb-4 sm:px-5">
                    <table class="rd-report-table">
                        <thead><tr><th>Days</th>@foreach (DeliveryReport::GROUPS as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach (array_reverse($timeline) as $row)
                                <tr><td>{{ $row['label'] }}</td>@foreach (DeliveryReport::GROUPS as $key => $label)<td>{{ number_format($row[$key]) }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    </div>

    <div class="grid gap-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="rd-heading font-semibold">{{ $selected ? DeliveryReport::GROUPS[$selected] : 'All parcels' }}, sent {{ $days }}</h2>
            @if ($selected)
                <button type="button" wire:click="show('')" class="rd-chip">Show all</button>
            @endif
        </div>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
