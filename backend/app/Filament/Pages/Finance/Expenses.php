<?php

namespace App\Filament\Pages\Finance;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Expenses extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingDown;

    protected static ?string $navigationLabel = 'Expenses';

    protected static ?string $title = 'Expenses';

    protected static ?string $slug = 'expenses';

    protected static ?int $navigationSort = 2;
}
