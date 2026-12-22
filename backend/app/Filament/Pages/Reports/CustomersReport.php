<?php

namespace App\Filament\Pages\Reports;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CustomersReport extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $title = 'Customers Report';

    protected static ?string $slug = 'reports/customers';

    protected static ?int $navigationSort = 3;
}
