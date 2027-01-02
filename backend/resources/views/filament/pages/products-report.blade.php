@php
    use App\Filament\Resources\Products\ProductResource;
    use App\Services\SalesReport;

    $taka = fn (int $amount): string => ($amount < 0 ? '−' : '') . '৳' . number_format(abs($amount));
    $count = fn (int $n, string $one): string => number_format($n) . ' ' . $one . ($n === 1 ? '' : 's');
    $change = fn (string $key): ?int => $previous[$key] > 0 ? (int) round(($totals[$key] - $previous[$key]) / $previous[$key] * 100) : null;

    $tiles = [
        ['Product sales', $taka($totals['sales']), 'Before: ' . $taka($previous['sales']), 'heroicon-o-banknotes', 'gold', $change('sales')],
        ['Pieces sold', number_format($totals['pieces']), 'Before: ' . number_format($previous['pieces']), 'heroicon-o-shopping-bag', 'green', $change('pieces')],
        ['Different products sold', number_format($totals['products']), 'Before: ' . number_format($previous['products']), 'heroicon-o-tag', 'sky', $change('products')],
        ['Not selling', number_format($idleTotals['products']), "No sale in the last {$idleDays} days", 'heroicon-o-archive-box', 'rose', null],
    ];
    $topProduct = max(1, (int) $products->max($selectedSort));
    $categorySales = max(1, $totals['sales']);
@endphp

<x-filament-panels::page>
    @include('filament.pages.report-filters')

    <div class="grid gap-4 transition-opacity lg:gap-6" wire:loading.class="opacity-50" wire:target="choosePeriod, from, to, channel, sort, idle, allIdle">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach ($tiles as [$label, $value, $note, $icon, $tone, $trend])
                @include('filament.pages.tile')
            @endforeach
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <section class="rd-card min-w-0 p-4 sm:p-5">
                @include('filament.pages.card-title', [
                    'icon' => 'heroicon-o-trophy',
                    'tone' => 'gold',
                    'title' => 'Products sold',
                    'note' => ($totals['products'] > $products->count() ? "The best {$products->count()} of " . number_format($totals['products']) . '. ' : '') . 'Sales are before order discounts.',
                ])
                @if ($products->isEmpty())
                    @include('filament.pages.nothing', ['icon' => 'heroicon-o-shopping-bag', 'title' => 'No sales in these days', 'note' => 'Orders show up here once they are confirmed.'])
                @else
                    @include('filament.pages.segments', ['property' => 'sort', 'options' => $sorts, 'chosen' => $selectedSort, 'label' => 'Sort by'])
                    <ol class="rd-rank mt-3">
                        @foreach ($products as $product)
                            @php
                                $notes = [
                                    'sales' => $taka($product['sales']),
                                    'pieces' => $count($product['pieces'], 'piece'),
                                    ...($seesProfit ? ['profit' => $product['profit'] === null ? 'No buy price' : 'Profit ' . $taka($product['profit'])] : []),
                                ];
                            @endphp
                            <li wire:key="product-{{ $product['id'] }}">
                                <a href="{{ ProductResource::getUrl('edit', ['record' => $product['id']]) }}">
                                    <span class="rd-rank-picture">
                                        @include('filament.pages.rank-photo', ['image' => $product['image']])
                                        <span class="rd-rank-number">{{ $loop->iteration }}</span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="rd-rank-top">
                                            <span class="rd-rank-name">{{ $product['name'] }}</span>
                                            <span class="rd-rank-value">{{ $notes[$selectedSort] }}</span>
                                        </span>
                                        <span class="rd-bar block"><span style="width: {{ round(max(0, $product[$selectedSort] ?? 0) / $topProduct * 100, 1) }}%"></span></span>
                                        <span class="rd-rank-note">
                                            {{ implode(' · ', array_diff_key($notes, [$selectedSort => ''])) }}
                                            @if ($seesProfit && $product['uncosted'] && $product['profit'] !== null)
                                                <span class="text-amber-800 dark:text-amber-300">{{ $count($product['uncosted'], 'piece') }} without a buy price, not in the profit</span>
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                    @if ($seesProfit)
                        <p class="rd-text mt-3 text-xs leading-relaxed">Profit is after the product's share of order discounts and its buy price. Delivery and expenses are not in it.</p>
                    @endif
                @endif
            </section>

            <div class="grid min-w-0 gap-4 lg:gap-6">
                @if ($categories->isNotEmpty())
                    <section class="rd-card min-w-0 p-4 sm:p-5">
                        @include('filament.pages.card-title', ['icon' => 'heroicon-o-squares-2x2', 'tone' => 'sky', 'title' => 'Categories', 'note' => 'Each one\'s part of the product sales.'])
                        <ul class="mt-5 grid gap-5">
                            @foreach ($categories as $category)
                                @php $share = $category['sales'] / $categorySales * 100; @endphp
                                <li class="rd-bar-row">
                                    <span class="rd-bar-name">{{ $category['name'] }}</span>
                                    <span class="rd-bar-value">{{ $share > 0 && $share < 1 ? 'Under 1' : round($share) }}%</span>
                                    <span class="rd-bar"><span style="width: {{ round($share, 1) }}%"></span></span>
                                    <span class="rd-bar-note">{{ $taka($category['sales']) }} · {{ $count($category['pieces'], 'piece') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rd-card min-w-0 p-4 sm:p-5">
                    @include('filament.pages.card-title', ['icon' => 'heroicon-o-archive-box', 'tone' => 'rose', 'title' => 'Not selling', 'note' => 'In stock today, but not sold anywhere. The days and page chosen above do not change this list. Products added in this time are left out.'])
                    @include('filament.pages.segments', ['property' => 'idle', 'options' => array_combine($this::IDLE_DAYS, array_map(fn (int $number): string => "{$number} days", $this::IDLE_DAYS)), 'chosen' => $idleDays, 'label' => 'Days without a sale'])

                    @if ($idleProducts->isEmpty())
                        @include('filament.pages.nothing', ['icon' => 'heroicon-o-check-badge', 'title' => 'Nothing here', 'note' => "Every older product in stock was sold in the last {$idleDays} days."])
                    @else
                        <dl @class(['mt-4 grid gap-3', 'grid-cols-2' => $seesProfit])>
                            <div class="rd-box">
                                <dt class="rd-text text-xs">At selling price</dt>
                                <dd class="rd-heading mt-0.5 text-lg font-semibold tabular-nums">{{ $taka($idleTotals['value']) }}</dd>
                                <dd class="rd-text text-xs">{{ $count($idleTotals['pieces'], 'piece') }}</dd>
                            </div>
                            @if ($seesProfit)
                                <div class="rd-box">
                                    <dt class="rd-text text-xs">At buy price</dt>
                                    <dd class="rd-heading mt-0.5 text-lg font-semibold tabular-nums">{{ $taka($idleTotals['cost']) }}</dd>
                                    <dd class="rd-text text-xs">{{ $idleTotals['uncosted'] ? $count($idleTotals['uncosted'], 'product') . ' without one' : 'Money on the shelf' }}</dd>
                                </div>
                            @endif
                        </dl>
                        <ul class="rd-rank mt-3">
                            @foreach ($idleProducts as $product)
                                <li wire:key="idle-{{ $product['id'] }}">
                                    <a href="{{ ProductResource::getUrl('edit', ['record' => $product['id']]) }}">
                                        @include('filament.pages.rank-photo', ['image' => $product['image']])
                                        <span class="min-w-0">
                                            <span class="rd-rank-top">
                                                <span class="rd-rank-name">{{ $product['name'] }}</span>
                                                <span class="rd-rank-value">{{ $taka($product['value']) }}</span>
                                            </span>
                                            <span class="rd-rank-note">
                                                {{ $count($product['stock'], 'piece') }}
                                                <span class="rd-product-pill rd-product-pill-{{ $product['last_sold'] ? 'amber' : 'red' }}">{{ $product['last_sold'] ? 'Last sold ' . SalesReport::days($product['last_sold'], $product['last_sold']) : 'Never sold' }}</span>
                                                @if (! $product['active'])
                                                    <span class="rd-product-pill rd-product-pill-gray">Not for sale</span>
                                                @endif
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($idleTotals['products'] > $idleProducts->count())
                            <button type="button" class="rd-chip mt-3 w-full" wire:click="$set('allIdle', true)">Show all {{ number_format($idleTotals['products']) }}</button>
                        @endif
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
