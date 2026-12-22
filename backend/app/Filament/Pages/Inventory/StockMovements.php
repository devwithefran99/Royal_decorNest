<?php

namespace App\Filament\Pages\Inventory;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StockMovements extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Stock Movements';

    protected static ?string $title = 'Stock Movements';

    protected static ?string $slug = 'stock-movements';

    protected static ?int $navigationSort = 2;
}
