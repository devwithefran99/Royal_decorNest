<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ChoosesDays;
use App\Models\SalesChannel;
use App\Services\SalesReport as Report;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

/** What was sold, where and how much was earned. The sums are in App\Services\SalesReport. */
class SalesReport extends Page
{
    use ChoosesDays;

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
}
