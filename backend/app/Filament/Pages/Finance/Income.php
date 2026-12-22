<?php

namespace App\Filament\Pages\Finance;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Income extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?string $navigationLabel = 'Income';

    protected static ?string $title = 'Income';

    protected static ?string $slug = 'income';

    protected static ?int $navigationSort = 1;
}
