<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;

class CustomerSignupsChart extends ChartWidget
{
    protected ?string $heading = 'Customer Signups';

    protected ?string $description = 'New customer accounts over time';

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 8];

    protected ?string $maxHeight = '280px';

    public ?string $filter = 'year';

    protected function getFilters(): ?array
    {
        return [
            'week' => 'Last 7 days',
            'month' => 'Last 30 days',
            'year' => 'Last 12 months',
        ];
    }

    protected function getData(): array
    {
        [$period, $format, $label] = match ($this->filter) {
            'week' => [CarbonPeriod::create(today()->subDays(6), '1 day', today()), 'Y-m-d', 'D'],
            'month' => [CarbonPeriod::create(today()->subDays(29), '1 day', today()), 'Y-m-d', 'd M'],
            default => [CarbonPeriod::create(today()->startOfMonth()->subMonths(11), '1 month', today()->startOfMonth()), 'Y-m', 'M'],
        };

        $counts = Customer::where('created_at', '>=', $period->getStartDate())
            ->pluck('created_at')
            ->countBy(fn ($date) => $date->format($format));

        $labels = [];
        $data = [];
        foreach ($period as $date) {
            $labels[] = $date->format($label);
            $data[] = $counts->get($date->format($format), 0);
        }

        return [
            'datasets' => [[
                'label' => 'Signups',
                'data' => $data,
                'backgroundColor' => '#e5b52e',
                'hoverBackgroundColor' => '#c9961c',
                'borderRadius' => 6,
                'borderSkipped' => false,
                'maxBarThickness' => 22,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    // Keep labels flat on phones; Chart.js skips some instead of tilting them.
                    'ticks' => ['maxRotation' => 0, 'autoSkip' => true, 'autoSkipPadding' => 8],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'border' => ['display' => false],
                    'grid' => ['color' => 'rgba(140, 120, 80, 0.12)'],
                ],
            ],
        ];
    }
}
