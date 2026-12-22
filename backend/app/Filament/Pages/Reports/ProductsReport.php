<?php

namespace App\Filament\Pages\Reports;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ProductsReport extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $title = 'Products Report';

    protected static ?string $slug = 'reports/products';

    protected static ?int $navigationSort = 2;
}
