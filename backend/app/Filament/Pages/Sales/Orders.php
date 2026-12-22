<?php

namespace App\Filament\Pages\Sales;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Orders extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Orders';

    protected static ?string $title = 'Orders';

    protected static ?string $slug = 'orders';

    protected static ?int $navigationSort = 1;
}
