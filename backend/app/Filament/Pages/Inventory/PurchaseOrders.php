<?php

namespace App\Filament\Pages\Inventory;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PurchaseOrders extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Purchase Orders';

    protected static ?string $title = 'Purchase Orders';

    protected static ?string $slug = 'purchase-orders';

    protected static ?int $navigationSort = 5;
}
