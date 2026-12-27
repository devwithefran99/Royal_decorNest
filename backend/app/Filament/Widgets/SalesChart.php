<?php

namespace App\Filament\Widgets;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Locked;

/** The bars on the sales report. The page works out the numbers and passes them in. */
class SalesChart extends ChartWidget
{
    /** Only for the report, not the Overview. */
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Sales over time';

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    /** @var array<string> */
    #[Locked]
    public array $labels = [];

    /** @var array<int> */
    #[Locked]
    public array $sales = [];

    /** @var array<int> */
    #[Locked]
    public array $orders = [];

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        return [
            'datasets' => [[
                'label' => 'Sales',
                'data' => $this->sales,
                'orders' => $this->orders,
                'backgroundColor' => '#b08212',
                'hoverBackgroundColor' => '#8f690c',
                'borderRadius' => 4,
                'maxBarThickness' => 24,
            ]],
            'labels' => $this->labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        displayColors: false,
                        callbacks: {
                            label: (c) => '৳' + c.parsed.y.toLocaleString('en-US'),
                            afterLabel: (c) => c.dataset.orders[c.dataIndex] + (c.dataset.orders[c.dataIndex] === 1 ? ' order' : ' orders'),
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 12 },
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(140, 120, 80, 0.12)' },
                        ticks: {
                            precision: 0,
                            maxTicksLimit: 5,
                            callback: (v) => '৳' + (v >= 100000 ? v / 100000 + ' lakh' : v.toLocaleString('en-US')),
                        },
                    },
                },
            }
        JS);
    }
}
