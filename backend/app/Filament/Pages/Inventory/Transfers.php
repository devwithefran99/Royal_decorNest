<?php

namespace App\Filament\Pages\Inventory;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Transfers extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Transfers';

    protected static ?string $title = 'Stock Transfers';

    protected static ?string $slug = 'stock-transfers';

    protected static ?int $navigationSort = 3;
}
