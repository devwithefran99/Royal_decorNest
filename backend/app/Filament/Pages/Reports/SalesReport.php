<?php

namespace App\Filament\Pages\Reports;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SalesReport extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Sales';

    protected static ?string $title = 'Sales Report';

    protected static ?string $slug = 'reports/sales';

    protected static ?int $navigationSort = 1;
}
