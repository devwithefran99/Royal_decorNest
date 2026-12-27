@php
    use App\Filament\Pages\Reports\SalesReport;
    use App\Filament\Resources\Orders\OrderResource;
    use App\Filament\Resources\Products\ProductResource;
    use App\Filament\Widgets\SalesChart;

    $taka = fn (int $amount): string => ($amount < 0 ? '−' : '') . '৳' . number_format(abs($amount));
    $count = fn (int $n, string $one): string => number_format($n) . ' ' . $one . ($n === 1 ? '' : 's');

    $cards = array_filter([
        ['Total sales', 'sales', true],
        $seesProfit ? ['Profit', 'profit', true] : null,
        ['Orders', 'orders', false],
        ['Average order', 'average', true],
        $seesProfit ? null : ['Pieces sold', 'pieces', false],
    ]);
    $topChannel = max(1, (int) $byChannel->max('sales'));
    $topProduct = max(1, (int) $products->max('sales'));
@endphp

<x-filament-panels::page>
    {{-- Filters --}}
    <div class="grid gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Period">
            @foreach (SalesReport::PERIODS as $key => $label)
                <button
                    type="button"
                    wire:click="choosePeriod('{{ $key }}')"
                    aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                    @class(['rd-chip', 'rd-chip-on' => $period === $key])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-end">
            @if ($period === 'custom')
                <label class="rd-text grid gap-1 text-xs font-medium">
                    From
                    <input type="date" class="rd-input" wire:model.live.debounce.600ms="from" max="{{ $today }}" />
                </label>
                <label class="rd-text grid gap-1 text-xs font-medium">
                    To
                    <input type="date" class="rd-input" wire:model.live.debounce.600ms="to" max="{{ $today }}" />
                </label>
            @endif

            <label class="rd-text col-span-2 grid gap-1 text-xs font-medium sm:w-56">
                Sold from
                <select class="rd-input" wire:model.live="channel">
                    <option value="">All pages and shop</option>
                    @foreach ($channels as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <p class="rd-text text-sm">
            <strong class="rd-heading">{{ $days }}</strong>, compared with {{ $previousDays }}
        </p>
    </div>

    <div class="grid gap-4 transition-opacity lg:gap-6" wire:loading.class="opacity-50" wire:target="choosePeriod, from, to, channel">
        {{-- Headline numbers --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach ($cards as [$label, $key, $isMoney])
                @php
                    $now = $totals[$key];
                    $before = $previous[$key];
                    $change = $before > 0 ? (int) round(($now - $before) / $before * 100) : null;
                @endphp
                <div class="rd-card min-w-0 p-4 sm:p-5">
                    <p class="rd-text text-[13px] font-medium sm:text-sm">{{ $label }}</p>
                    <p class="rd-heading mt-1 text-xl font-semibold sm:text-2xl">{{ $isMoney ? $taka($now) : number_format($now) }}</p>
                    <p @class([
                        'mt-1 flex items-center gap-1 text-xs font-medium',
                        'text-emerald-700 dark:text-emerald-400' => $change > 0,
                        'text-rose-700 dark:text-rose-400' => $change < 0,
                        'rd-text' => ! $change,
                    ])>
                        @if ($change)
                            <x-filament::icon :icon="$change > 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down'" class="h-4 w-4 shrink-0" />
                            {{ ($change > 0 ? '+' : '−') . number_format(abs($change)) }}%
                        @endif
                        <span class="rd-text font-normal">
                            {{ $change === 0 ? ($now === $before ? 'Same as' : 'About the same as') : ($change ? 'from' : 'Before:') }}
                            {{ $isMoney ? $taka($before) : number_format($before) }}
                        </span>
                    </p>
                </div>
            @endforeach
        </div>

        @if ($totals['orders'] === 0)
            <div class="rd-card p-8 text-center">
                <p class="rd-heading font-semibold">No sales in these days</p>
                <p class="rd-text mt-1 text-sm">Orders show up here once they are confirmed.</p>
            </div>
        @elseif (count($timeline) > 1)
            <div>
                @livewire(SalesChart::class, [
                    'labels' => array_column($timeline, 'label'),
                    'sales' => array_column($timeline, 'sales'),
                    'orders' => array_column($timeline, 'orders'),
                ], key('chart-' . md5(json_encode($timeline))))

                <details class="rd-card mt-3" wire:key="days-{{ implode('-', $range) }}">
                    <summary class="rd-heading cursor-pointer px-4 py-3 text-sm font-medium sm:px-5">See these numbers as a list</summary>
                    <div class="max-h-96 overflow-y-auto px-4 pb-4 sm:px-5">
                        <table class="rd-report-table">
                            <thead>
                                <tr>
                                    <th>Days</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                    @if ($seesProfit) <th>Profit</th> @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_reverse($timeline) as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>{{ number_format($row['orders']) }}</td>
                                        <td>{{ $taka($row['sales']) }}</td>
                                        @if ($seesProfit) <td>{{ $taka($row['profit']) }}</td> @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        @endif

        <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
            @if ($products->isNotEmpty())
                <section class="rd-card p-4 sm:p-5">
                    <h2 class="rd-heading font-semibold">Best-selling products</h2>
                    <p class="rd-text mt-0.5 text-xs">By sales, before order discounts</p>
                    <ol class="mt-4 grid gap-4">
                        @foreach ($products as $product)
                            <li>
                                <a href="{{ ProductResource::getUrl('edit', ['record' => $product->id]) }}" class="rd-bar-row">
                                    <span class="rd-bar-name">{{ $product->name }}</span>
                                    <span class="rd-bar-value">{{ $taka((int) $product->sales) }}</span>
                                    <span class="rd-bar"><span style="width: {{ round($product->sales / $topProduct * 100, 1) }}%"></span></span>
                                    <span class="rd-bar-note">{{ $count((int) $product->pieces, 'piece') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <div class="grid gap-4 lg:gap-6">
                @if (! $selectedChannel && $byChannel->isNotEmpty())
                    <section class="rd-card p-4 sm:p-5">
                        <h2 class="rd-heading font-semibold">Where it was sold</h2>
                        <ul class="mt-4 grid gap-4">
                            @foreach ($byChannel as $id => $row)
                                <li class="rd-bar-row">
                                    <span class="rd-bar-name">{{ $channels[$id] ?? '—' }}</span>
                                    <span class="rd-bar-value">{{ $taka($row['sales']) }}</span>
                                    <span class="rd-bar"><span style="width: {{ round($row['sales'] / $topChannel * 100, 1) }}%"></span></span>
                                    <span class="rd-bar-note">{{ $count($row['orders'], 'order') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rd-card p-4 sm:p-5">
                    <h2 class="rd-heading font-semibold">How the total adds up</h2>
                    <dl class="rd-sums mt-3">
                        <div><dt>Products ({{ $count($totals['pieces'], 'piece') }})</dt><dd>{{ $taka($totals['products']) }}</dd></div>
                        <div><dt>Order discounts</dt><dd>{{ $taka(-$totals['discount']) }}</dd></div>
                        <div><dt>Delivery charges</dt><dd>{{ $taka($totals['delivery']) }}</dd></div>
                        <div class="rd-sums-total"><dt>Total sales</dt><dd>{{ $taka($totals['sales']) }}</dd></div>
                    </dl>
                    @if ($seesProfit)
                        <p class="rd-text mt-3 text-xs leading-relaxed">
                            Profit is products minus discounts and buy prices. Delivery charges and other costs are not in it.
                            @if ($totals['uncosted'])
                                <strong class="text-amber-800 dark:text-amber-300">
                                    {{ $count($totals['uncosted'], 'piece') }} had no buy price when sold, so {{ $totals['uncosted'] === 1 ? 'it is' : 'they are' }} left out of the profit.
                                </strong>
                            @endif
                        </p>
                    @endif
                </section>

                <section class="rd-card p-4 sm:p-5">
                    <h2 class="rd-heading font-semibold">Not counted as sales</h2>
                    <dl class="rd-sums mt-3">
                        @foreach (['pending' => 'Waiting to be confirmed', 'cancelled' => 'Cancelled', 'returned' => 'Returned'] as $status => $label)
                            <div>
                                <dt><a class="underline-offset-4 hover:underline" href="{{ OrderResource::getUrl('index', ['tab' => $status]) }}">{{ $label }}</a></dt>
                                <dd>{{ $count($notCounted[$status]['orders'], 'order') }} · {{ $taka($notCounted[$status]['total']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
