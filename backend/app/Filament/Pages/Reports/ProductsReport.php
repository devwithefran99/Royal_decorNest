<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Concerns\ChoosesDays;
use App\Models\SalesChannel;
use App\Services\ProductReport;
use App\Services\SalesReport as Report;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

/** What sells and what stays on the shelf. The sums are in App\Services\ProductReport. */
class ProductsReport extends Page
{
    use ChoosesDays;

    /** Days without a sale before a product is on the "Not selling" list. */
    public const IDLE_DAYS = [30, 60, 90];

    private const SHORT_LIST = 10;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $title = 'Products Report';

    protected static ?string $slug = 'reports/products';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.products-report';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $channel = '';

    #[Url]
    public string $sort = 'sales';

    #[Url]
    public string $idle = '60';

    public bool $allIdle = false;

    public function getSubheading(): ?string
    {
        return 'What sells, and what stays on the shelf.';
    }

    protected function getViewData(): array
    {
        [$from, $to, $previousFrom, $previousTo] = $this->range();
        $channels = SalesChannel::orderBy('id')->pluck('name', 'id');
        $channel = $channels->has((int) $this->channel) ? (int) $this->channel : null;

        // The buy price and profit are for the super admin only: others do not even get the numbers
        $seesProfit = (bool) auth('admin')->user()?->isSuperAdmin();
        $sorts = $seesProfit ? ProductReport::SORTS : array_diff_key(ProductReport::SORTS, ['profit' => '']);
        $sort = isset($sorts[$this->sort]) ? $this->sort : 'sales';
        $idleDays = in_array((int) $this->idle, self::IDLE_DAYS, true) ? (int) $this->idle : 60;

        $report = new ProductReport($from, $to, $channel);
        $idle = ProductReport::notSelling($idleDays);

        return [
            'days' => Report::days($from, $to),
            'previousDays' => Report::days($previousFrom, $previousTo),
            'today' => $this->today()->toDateString(),
            'channels' => $channels,
            'seesProfit' => $seesProfit,
            'sorts' => $sorts,
            'selectedSort' => $sort,
            'totals' => $report->totals(),
            'previous' => (new ProductReport($previousFrom, $previousTo, $channel))->totals(),
            'products' => $report->top($sort)->map(fn (array $row): array => $seesProfit ? $row : [...$row, 'profit' => null, 'uncosted' => null]),
            'categories' => $report->categories(),
            'idleDays' => $idleDays,
            'idleTotals' => [
                'products' => $idle->count(),
                'pieces' => $idle->sum('stock'),
                'value' => $idle->sum('value'),
                'cost' => $seesProfit ? $idle->sum('cost') : null,
                'uncosted' => $seesProfit ? $idle->whereNull('cost')->count() : null,
            ],
            'idleProducts' => $idle
                ->when(! $this->allIdle, fn ($rows) => $rows->take(self::SHORT_LIST))
                ->map(fn (array $row): array => $seesProfit ? $row : [...$row, 'cost' => null]),
        ];
    }
}
