<?php

namespace App\Filament\Pages\Delivery;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Shipments extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Shipments';

    protected static ?string $title = 'Shipments';

    protected static ?string $slug = 'shipments';

    protected static ?int $navigationSort = 1;
}
