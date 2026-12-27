<?php

namespace App\Filament\Pages\Reports;

use App\Models\SalesChannel;
use App\Services\SalesReport as Report;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Throwable;
use UnitEnum;

/** What was sold, where and how much was earned. The sums are in App\Services\SalesReport. */
class SalesReport extends Page
{
    public const PERIODS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'week' => 'Last 7 days',
        'month' => 'This month',
        'last_month' => 'Last month',
        'custom' => 'Choose dates',
    ];

    private const MAX_DAYS = 366;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Sales';

    protected static ?string $title = 'Sales Report';

    protected static ?string $slug = 'reports/sales';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.sales-report';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $channel = '';

    public function getSubheading(): ?string
    {
        return 'Confirmed, shipped and delivered orders, by the day they were made.';
    }

    /** "Choose dates" starts from the days on the screen. */
    public function choosePeriod(string $period): void
    {
        if ($period === 'custom' && $this->period !== 'custom') {
            [$from, $to] = $this->range();
            $this->from = $from->toDateString();
            $this->to = $to->toDateString();
        }
        $this->period = $period;
    }

    protected function getViewData(): array
    {
        [$from, $to, $previousFrom, $previousTo] = $this->range();
        $channels = SalesChannel::orderBy('id')->pluck('name', 'id');
        $channel = $channels->has((int) $this->channel) ? (int) $this->channel : null;

        $report = new Report($from, $to, $channel);
        $totals = $report->totals();
        $previous = (new Report($previousFrom, $previousTo, $channel))->totals();
        // The buy price and profit are for the super admin only: others do not even get the numbers
        $seesProfit = (bool) auth('admin')->user()?->isSuperAdmin();
        $hide = fn (array $row): array => $seesProfit ? $row : [...$row, 'profit' => null, 'uncosted' => null];

        return [
            'days' => Report::days($from, $to),
            'previousDays' => Report::days($previousFrom, $previousTo),
            'today' => $this->today()->toDateString(),
            'range' => [$from->toDateString(), $to->toDateString()],
            'channels' => $channels,
            'selectedChannel' => $channel,
            'seesProfit' => $seesProfit,
            'totals' => $hide($totals),
            'previous' => $hide($previous),
            'timeline' => array_map($hide, $report->timeline()),
            'byChannel' => $report->channels(),
            'products' => $report->topProducts(),
            'notCounted' => $report->notCounted(),
        ];
    }

    /** The days shown, then the days they are compared with. @return array<CarbonImmutable> */
    private function range(): array
    {
        $today = $this->today();
        $month = $today->startOfMonth();

        [$from, $to] = match ($this->period) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [$today->subDays(6), $today],
            'last_month' => [$month->subMonth(), $month->subDay()],
            'custom' => $this->customRange(),
            default => [$month, $today],
        };

        return [$from, $to, ...match ($this->period) {
            'today', 'yesterday', 'week', 'custom' => [$from->subDays((int) $from->diffInDays($to) + 1), $from->subDay()],
            'last_month' => [$from->subMonth(), $from->subDay()],
            // 1–15 December next to 1–15 November
            default => [$from->subMonth(), $to->subMonthNoOverflow()],
        }];
    }

    /** Dates come from the browser or the address bar: put in order, not after today, at most a year. */
    private function customRange(): array
    {
        $today = $this->today();
        $to = ($this->date($this->to) ?? $today)->min($today);
        $from = ($this->date($this->from) ?? $to)->min($today);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from->max($to->subDays(self::MAX_DAYS - 1)), $to];
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^20\d\d-\d\d-\d\d$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'Asia/Dhaka')->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Dhaka')->startOfDay();
    }
}
