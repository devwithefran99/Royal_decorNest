<?php

namespace App\Filament\Pages\Finance;

use App\Filament\Concerns\ChoosesDays;
use App\Services\ProfitReport;
use App\Services\SalesReport;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use UnitEnum;

/** What the shop really earned. The sums are in App\Services\ProfitReport. */
class FinancialReports extends Page
{
    use ChoosesDays;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Financial Reports';

    protected static ?string $title = 'Financial Reports';

    protected static ?string $slug = 'financial-reports';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.financial-reports';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /** Profit and salaries are for the super admin only. */
    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'What is left after buy prices and expenses.';
    }

    protected function getViewData(): array
    {
        [$from, $to, $previousFrom, $previousTo] = $this->range();
        $report = new ProfitReport($from, $to);

        return [
            'days' => SalesReport::days($from, $to),
            'previousDays' => SalesReport::days($previousFrom, $previousTo),
            'today' => $this->today()->toDateString(),
            'range' => [$from->toDateString(), $to->toDateString()],
            'totals' => $report->totals(),
            'previous' => (new ProfitReport($previousFrom, $previousTo))->totals(),
            'categories' => $report->byCategory(),
            'timeline' => $report->timeline(),
        ];
    }
}
