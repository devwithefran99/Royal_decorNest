<?php

namespace App\Filament\Pages\Reports;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StaffPerformance extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Staff Performance';

    protected static ?string $title = 'Staff Performance';

    protected static ?string $slug = 'reports/staff';

    protected static ?int $navigationSort = 4;
}
