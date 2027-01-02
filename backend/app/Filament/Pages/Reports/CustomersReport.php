<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ChoosesDays;
use App\Models\SalesChannel;
use App\Services\CustomerReport;
use App\Services\SalesReport as Report;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

/** Who buys, and who buys again. The sums are in App\Services\CustomerReport. */
class CustomersReport extends Page
{
    use ChoosesDays;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $title = 'Customers Report';

    protected static ?string $slug = 'reports/customers';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.customers-report';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $channel = '';

    #[Url]
    public string $sort = 'spent';

    public function getSubheading(): ?string
    {
        return 'Who bought, and who had bought before. One mobile number is one customer.';
    }

    protected function getViewData(): array
    {
        [$from, $to, $previousFrom, $previousTo] = $this->range();
        $channels = SalesChannel::orderBy('id')->pluck('name', 'id');
        $channel = $channels->has((int) $this->channel) ? (int) $this->channel : null;
        $sort = isset(CustomerReport::SORTS[$this->sort]) ? $this->sort : 'spent';
        $report = new CustomerReport($from, $to, $channel);

        return [
            'days' => Report::days($from, $to),
            'previousDays' => Report::days($previousFrom, $previousTo),
            'today' => $this->today()->toDateString(),
            'channels' => $channels,
            'selectedSort' => $sort,
            'totals' => $report->totals(),
            'previous' => (new CustomerReport($previousFrom, $previousTo, $channel))->totals(),
            'money' => $report->money(),
            'customers' => $report->top($sort),
            'unknown' => $report->unknown(),
        ];
    }
}
