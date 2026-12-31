@php
    use App\Filament\Pages\Reports\SalesReport;
    use App\Filament\Resources\Expenses\ExpenseResource;

    $taka = fn (int $amount): string => ($amount < 0 ? '−' : '') . '৳' . number_format(abs($amount));
    $cards = [
        ['Profit from products', 'profit'],
        ['Expenses', 'expenses'],
        ['Net profit', 'net'],
    ];
    $topCategory = max(1, (int) $categories->max());
    $loss = 'text-rose-700 dark:text-rose-400';
@endphp

<x-filament-panels::page>
    <div class="grid gap-3">
        @include('filament.pages.period')

        @if ($period === 'custom')
            <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-end">
                @include('filament.pages.period-dates')
            </div>
        @endif

        <p class="rd-text text-sm">
            <strong class="rd-heading">{{ $days }}</strong>, compared with {{ $previousDays }}
        </p>
    </div>

    <div class="grid gap-4 transition-opacity lg:gap-6" wire:loading.class="opacity-50" wire:target="choosePeriod, from, to">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:gap-6">
            @foreach ($cards as [$label, $key])
                <div @class(['rd-card min-w-0 p-4 sm:p-5', 'col-span-2 sm:col-span-1' => $key === 'net'])>
                    <p class="rd-text text-[13px] font-medium sm:text-sm">{{ $label }}</p>
                    <p @class(['mt-1 text-xl font-semibold sm:text-2xl', $loss => $totals[$key] < 0, 'rd-heading' => $totals[$key] >= 0])>{{ $taka($totals[$key]) }}</p>
                    <p class="rd-text mt-1 text-xs">Before: {{ $taka($previous[$key]) }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <section class="rd-card p-4 sm:p-5">
                <h2 class="rd-heading font-semibold">How it adds up</h2>
                <dl class="rd-sums mt-3">
                    <div><dt>Products sold</dt><dd>{{ $taka($totals['products']) }}</dd></div>
                    <div><dt>Order discounts</dt><dd>{{ $taka(-$totals['discount']) }}</dd></div>
                    <div><dt>Buy prices</dt><dd>{{ $taka(-$totals['cost']) }}</dd></div>
                    @if ($totals['uncosted'])
                        <div><dt>Sold without a buy price</dt><dd>{{ $taka(-$totals['unknown']) }}</dd></div>
                    @endif
                    <div class="rd-sums-total"><dt>Profit from products</dt><dd>{{ $taka($totals['profit']) }}</dd></div>
                    <div><dt>Expenses</dt><dd>{{ $taka(-$totals['expenses']) }}</dd></div>
                    <div class="rd-sums-total"><dt>Net profit</dt><dd>{{ $taka($totals['net']) }}</dd></div>
                </dl>
                <p class="rd-text mt-3 text-xs leading-relaxed">
                    Delivery charges are not in it. Damaged and lost products are not taken off.
                    @if ($totals['uncosted'])
                        <strong class="text-amber-800 dark:text-amber-300">
                            {{ number_format($totals['uncosted']) }} {{ $totals['uncosted'] === 1 ? 'piece' : 'pieces' }} had no buy price when sold, so that money is left out of the profit.
                        </strong>
                    @endif
                    <a class="underline underline-offset-4" href="{{ SalesReport::getUrl(['period' => $period, 'from' => $range[0], 'to' => $range[1]]) }}">See the sales</a>
                </p>
            </section>

            <section class="rd-card p-4 sm:p-5">
                <h2 class="rd-heading font-semibold">Where the money went</h2>
                @if ($categories->isEmpty())
                    <p class="rd-text mt-3 text-sm">No expenses written for these days.</p>
                @else
                    <ul class="mt-4 grid gap-4">
                        @foreach ($categories as $name => $amount)
                            <li class="rd-bar-row">
                                <span class="rd-bar-name">{{ $name }}</span>
                                <span class="rd-bar-value">{{ $taka($amount) }}</span>
                                <span class="rd-bar"><span style="width: {{ round($amount / $topCategory * 100, 1) }}%"></span></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a class="rd-text mt-4 inline-block text-sm underline underline-offset-4" href="{{ ExpenseResource::getUrl() }}">See or add expenses</a>
            </section>
        </div>

        @if (count($timeline) > 1)
            <details class="rd-card" wire:key="days-{{ implode('-', $range) }}">
                <summary class="rd-heading cursor-pointer px-4 py-3 text-sm font-medium sm:px-5">See these numbers as a list</summary>
                <div class="max-h-96 overflow-y-auto px-4 pb-4 sm:px-5">
                    <table class="rd-report-table">
                        <thead>
                            <tr>
                                <th>Days</th>
                                <th>Profit</th>
                                <th>Expenses</th>
                                <th>Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_reverse($timeline) as $row)
                                <tr>
                                    <td>{{ $row['label'] }}</td>
                                    <td>{{ $taka($row['profit']) }}</td>
                                    <td>{{ $taka($row['expenses']) }}</td>
                                    <td @class([$loss => $row['net'] < 0])>{{ $taka($row['net']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </div>
</x-filament-panels::page>
