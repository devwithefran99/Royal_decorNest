<?php

namespace App\Filament\Widgets;

use App\Models\Admin;
use App\Models\Customer;
use Filament\Widgets\Widget;

class QuickStats extends Widget
{
    protected string $view = 'filament.widgets.quick-stats';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 4];

    protected function getViewData(): array
    {
        $thisWeek = Customer::where('created_at', '>=', now()->subDays(7))->count();
        $lastWeek = Customer::whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])->count();

        return [
            'stats' => [
                [
                    'label' => 'Total Customers',
                    'value' => Customer::count(),
                    'icon' => 'heroicon-o-users',
                    'tone' => 'gold',
                    'note' => '+'.$thisWeek.' this week',
                    'up' => $thisWeek > 0 ? true : null,
                ],
                [
                    'label' => 'Admins',
                    'value' => Admin::count(),
                    'icon' => 'heroicon-o-shield-check',
                    'tone' => 'sky',
                    'note' => Admin::where('is_active', true)->count().' active',
                    'up' => null,
                ],
                [
                    'label' => 'New This Week',
                    'value' => $thisWeek,
                    'icon' => 'heroicon-o-user-plus',
                    'tone' => 'green',
                    'note' => self::change($thisWeek, $lastWeek).' vs last week',
                    'up' => $thisWeek === $lastWeek ? null : $thisWeek > $lastWeek,
                ],
                [
                    'label' => 'Joined Today',
                    'value' => Customer::whereDate('created_at', today())->count(),
                    'icon' => 'heroicon-o-sparkles',
                    'tone' => 'rose',
                    'note' => now()->format('d M Y'),
                    'up' => null,
                ],
            ],
        ];
    }

    /** "+50%", "-20%", or "+0%" when there is nothing to compare with. */
    private static function change(int $now, int $before): string
    {
        if ($before === 0) {
            return $now > 0 ? '+100%' : '+0%';
        }

        $pct = (int) round(($now - $before) / $before * 100);

        return ($pct >= 0 ? '+' : '').$pct.'%';
    }
}
