<?php

namespace App\Filament\Pages\Reports;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class BranchReport extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Branch';

    protected static ?string $title = 'Branch Report';

    protected static ?string $slug = 'reports/branches';

    protected static ?int $navigationSort = 5;
}
