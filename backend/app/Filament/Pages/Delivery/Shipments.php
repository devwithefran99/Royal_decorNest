<?php

namespace App\Filament\Pages\Delivery;

use App\Filament\Concerns\ChoosesDays;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Services\CourierPayments;
use App\Services\DeliveryReport;
use App\Services\SalesReport;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use UnitEnum;

/** How many parcels went out and where they are now. The sums are in DeliveryReport. */
class Shipments extends Page implements HasTable
{
    use ChoosesDays {
        choosePeriod as private changePeriod;
    }
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static ?string $navigationLabel = 'Shipments';

    protected static ?string $title = 'Shipments';

    protected static ?string $slug = 'shipments';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.shipments';

    #[Url]
    public string $period = 'today';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    /** One of DeliveryReport::GROUPS, or empty for all. */
    #[Url]
    public string $group = '';

    public function getSubheading(): ?string
    {
        return 'Parcels by the day they were sent to Steadfast, and where they are now.';
    }

    public function choosePeriod(string $period): void
    {
        $this->changePeriod($period);
        $this->resetPage();
    }

    public function show(string $group): void
    {
        $this->group = $group === $this->group ? '' : $group;
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return OrdersTable::configure($table->query(fn (): Builder => $this->report()->orders($this->group())))
            ->emptyStateIcon(Heroicon::OutlinedTruck)
            ->emptyStateHeading('No parcels here');
    }

    protected function getViewData(): array
    {
        $report = $this->report();
        $balance = auth('admin')->user()?->isSuperAdmin() ? CourierPayments::balance() : null;

        return [
            'days' => SalesReport::days($report->from, $report->to),
            'today' => $this->today()->toDateString(),
            'totals' => $report->totals(),
            'timeline' => $report->timeline(),
            'oneDay' => $report->from->isSameDay($report->to),
            'now' => DeliveryReport::now(),
            'selected' => $this->group(),
            'balance' => $balance ? ['amount' => $balance['amount'], 'at' => $balance['at']->timezone(FilamentTimezone::get())->format('j M, g:i A')] : null,
        ];
    }

    private function report(): DeliveryReport
    {
        [$from, $to] = $this->range();

        return new DeliveryReport($from, $to);
    }

    /** It comes from the address bar. */
    private function group(): ?string
    {
        return array_key_exists($this->group, DeliveryReport::GROUPS) ? $this->group : null;
    }
}
