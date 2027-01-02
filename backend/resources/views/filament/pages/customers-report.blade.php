@php
    use App\Filament\Resources\Customers\CustomerResource;
    use App\Filament\Resources\Orders\OrderResource;
    use App\Models\Customer;
    use App\Services\CustomerReport;
    use App\Support\Phone;

    $taka = fn (int $amount): string => ($amount < 0 ? '−' : '') . '৳' . number_format(abs($amount));
    $count = fn (int $n, string $one): string => number_format($n) . ' ' . $one . ($n === 1 ? '' : 's');
    $change = fn (string $key): ?int => $previous[$key] > 0 ? (int) round(($totals[$key] - $previous[$key]) / $previous[$key] * 100) : null;

    $tiles = [
        ['Customers', number_format($totals['customers']), 'Before: ' . number_format($previous['customers']), 'heroicon-o-users', 'gold', $change('customers')],
        ['New', number_format($totals['new']), 'Before: ' . number_format($previous['new']), 'heroicon-o-user-plus', 'green', $change('new')],
        ['Bought before', number_format($totals['returning']), 'Before: ' . number_format($previous['returning']), 'heroicon-o-arrow-path', 'sky', $change('returning')],
        ['Average per customer', $taka($totals['average']), 'Before: ' . $taka($previous['average']), 'heroicon-o-banknotes', 'gold', $change('average')],
    ];
    $groups = [
        ['New customers', $totals['new'], $money['new'], 'var(--rd-chart-taken)'],
        ['Bought before', $totals['returning'], $money['returning'], 'var(--rd-chart-way)'],
    ];
    $allMoney = max(1, array_sum($money));
    $top = max(1, (int) $customers->max($selectedSort));
@endphp

<x-filament-panels::page>
    @include('filament.pages.report-filters')

    <div class="grid gap-4 transition-opacity lg:gap-6" wire:loading.class="opacity-50" wire:target="choosePeriod, from, to, channel, sort">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach ($tiles as [$label, $value, $note, $icon, $tone, $trend])
                @include('filament.pages.tile')
            @endforeach
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-5 lg:gap-6">
            @if ($customers->isNotEmpty() || $unknown['orders'])
                <div class="grid min-w-0 gap-4 lg:order-last lg:col-span-2 lg:gap-6">
                    @if ($customers->isNotEmpty())
                        <section class="rd-card min-w-0 p-4 sm:p-5">
                            @include('filament.pages.card-title', ['icon' => 'heroicon-o-chart-pie', 'tone' => 'sky', 'title' => 'Who the money came from', 'note' => 'New means the first time they ever bought.'])
                            <div class="rd-split" aria-hidden="true">
                                @foreach ($groups as [$name, $people, $amount, $color])
                                    @if ($amount > 0)
                                        <span style="flex-grow: {{ $amount }}; background: {{ $color }}" title="{{ $name }}: {{ $taka($amount) }}"></span>
                                    @endif
                                @endforeach
                            </div>
                            <dl class="grid gap-4">
                                @foreach ($groups as [$name, $people, $amount, $color])
                                    <div class="flex items-center gap-3">
                                        <span class="rd-dot" style="background: {{ $color }}"></span>
                                        <dt class="min-w-0 flex-1">
                                            <span class="rd-heading block text-sm font-medium">{{ $name }}</span>
                                            <span class="rd-text block text-xs">{{ $count($people, 'customer') }}</span>
                                        </dt>
                                        <dd class="text-end tabular-nums">
                                            <span class="rd-heading block text-sm font-semibold">{{ $taka($amount) }}</span>
                                            <span class="rd-text block text-xs">{{ round($amount / $allMoney * 100) }}%</span>
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    @if ($unknown['orders'])
                        <section class="rd-card flex min-w-0 items-center gap-3 p-4 sm:p-5">
                            <span class="rd-icon rd-icon-rose"><x-filament::icon icon="heroicon-o-phone-x-mark" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="rd-heading text-sm font-medium">{{ $count($unknown['orders'], 'sale') }} without a mobile number</p>
                                <p class="rd-text text-xs">Not in the numbers on this page</p>
                            </div>
                            <p class="rd-heading text-sm font-semibold tabular-nums">{{ $taka($unknown['sales']) }}</p>
                        </section>
                    @endif
                </div>
            @endif

            <section @class(['rd-card min-w-0 p-4 sm:p-5', $customers->isNotEmpty() || $unknown['orders'] ? 'lg:col-span-3' : 'lg:col-span-5'])>
                @include('filament.pages.card-title', [
                    'icon' => 'heroicon-o-trophy',
                    'tone' => 'gold',
                    'title' => 'Best customers',
                    'note' => ($totals['customers'] > $customers->count() ? "The best {$customers->count()} of " . number_format($totals['customers']) . '. ' : '') . 'Money includes delivery. Replacements are not counted as buying again.',
                ])
                @if ($customers->isEmpty())
                    @include('filament.pages.nothing', ['icon' => 'heroicon-o-user-group', 'title' => 'No customers with a mobile number', 'note' => 'They show up here once their order is confirmed.'])
                @else
                    @include('filament.pages.segments', ['property' => 'sort', 'options' => CustomerReport::SORTS, 'chosen' => $selectedSort, 'label' => 'Sort by'])
                    <ol class="rd-rank mt-3">
                        @foreach ($customers as $customer)
                            <li wire:key="customer-{{ $customer['phone'] }}">
                                <a href="{{ $customer['customer_id'] ? CustomerResource::getUrl('view', ['record' => $customer['customer_id']]) : OrderResource::getUrl('index', ['search' => $customer['phone']]) }}">
                                    <span class="rd-rank-picture">
                                        <span class="rd-icon rd-icon-gold" aria-hidden="true">{{ (new Customer(['name' => $customer['name'] ?? '?']))->initials() }}</span>
                                        <span class="rd-rank-number">{{ $loop->iteration }}</span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="rd-rank-top">
                                            <span class="rd-rank-name">{{ $customer['name'] ?? 'No name' }}</span>
                                            <span class="rd-rank-value">{{ $selectedSort === 'orders' ? $count($customer['orders'], 'time') : $taka($customer['spent']) }}</span>
                                        </span>
                                        <span class="rd-bar block"><span style="width: {{ round($customer[$selectedSort] / $top * 100, 1) }}%"></span></span>
                                        <span class="rd-rank-note">
                                            <span>{{ Phone::format($customer['phone']) }}</span>
                                            <span>{{ $selectedSort === 'orders' ? $taka($customer['spent']) : $count($customer['orders'], 'order') }}</span>
                                            <span class="rd-product-pill rd-product-pill-{{ $customer['is_new'] ? 'green' : 'gray' }}">{{ $customer['is_new'] ? 'New' : number_format($customer['ever']) . ' times until now' }}</span>
                                            @if ($customer['is_new'] && $customer['ever'] > $customer['orders'])
                                                <span>{{ number_format($customer['ever']) }} times until now</span>
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>
