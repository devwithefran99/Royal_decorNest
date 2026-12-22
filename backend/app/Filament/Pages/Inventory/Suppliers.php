<?php

namespace App\Filament\Pages\Inventory;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Suppliers extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Suppliers';

    protected static ?string $title = 'Suppliers';

    protected static ?string $slug = 'suppliers';

    protected static ?int $navigationSort = 6;
}
