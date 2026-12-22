<?php

namespace App\Filament\Pages\Inventory;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StockOverview extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Stock Overview';

    protected static ?string $title = 'Stock Overview';

    protected static ?string $slug = 'stock';

    protected static ?int $navigationSort = 1;
}
