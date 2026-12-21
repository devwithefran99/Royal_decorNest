<?php

namespace App\Filament\Widgets;

use App\Models\Admin;
use App\Models\Customer;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Customers', Customer::count())
                ->icon('heroicon-o-users'),
            Stat::make('New Customers (7 days)', Customer::where('created_at', '>=', now()->subDays(7))->count())
                ->icon('heroicon-o-user-plus'),
            Stat::make('Total Admins', Admin::count())
                ->icon('heroicon-o-shield-check'),
        ];
    }
}
