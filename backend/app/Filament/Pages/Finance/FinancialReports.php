<?php

namespace App\Filament\Pages\Finance;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FinancialReports extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Financial Reports';

    protected static ?string $title = 'Financial Reports';

    protected static ?string $slug = 'financial-reports';

    protected static ?int $navigationSort = 5;
}
