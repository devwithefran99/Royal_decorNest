<?php

namespace App\Filament\Widgets;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\Locked;

/** Stacked bars for the delivery pages. The page works out the numbers; the colours are in theme.css, for light and dark. */
class StackedChart extends ChartWidget
{
    /** Only for those pages, not the Overview. */
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    #[Locked]
    public string $title = '';

    #[Locked]
    public string $note = '';

    #[Locked]
    public bool $money = false;

    /** @var array<string> */
    #[Locked]
    public array $labels = [];

    /** @var array<array{label: string, color: string, data: array<int>}> color is a name in theme.css, like "--rd-chart-taken" */
    #[Locked]
    public array $series = [];

    public function getHeading(): ?string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->note ?: null;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        return ['datasets' => $this->series, 'labels' => $this->labels];
    }

    protected function getOptions(): RawJs
    {
        $sign = $this->money ? '৳' : '';

        return RawJs::make(<<<JS
            {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                datasets: {
                    bar: {
                        backgroundColor: (c) => getComputedStyle(c.chart.canvas).getPropertyValue(c.dataset.color),
                        hoverBackgroundColor: (c) => getComputedStyle(c.chart.canvas).getPropertyValue(c.dataset.color),
                        borderColor: (c) => getComputedStyle(c.chart.canvas).getPropertyValue('--rd-card'),
                        borderWidth: 1,
                        borderSkipped: false,
                        borderRadius: 4,
                        maxBarThickness: 26,
                    },
                },
                plugins: {
                    legend: { labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, padding: 14 } },
                    tooltip: {
                        usePointStyle: true,
                        filter: (item) => item.parsed.y !== 0,
                        callbacks: {
                            label: (c) => ' ' + c.dataset.label + ': {$sign}' + c.parsed.y.toLocaleString('en-US'),
                            footer: (items) => 'Total: {$sign}' + items.reduce((sum, item) => sum + item.parsed.y, 0).toLocaleString('en-US'),
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        border: { display: false },
                        ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 12 },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(140, 120, 80, 0.12)' },
                        ticks: {
                            precision: 0,
                            maxTicksLimit: 5,
                            callback: (v) => '{$sign}' + (v >= 100000 ? v / 100000 + ' lakh' : v.toLocaleString('en-US')),
                        },
                    },
                },
            }
        JS);
    }
}
