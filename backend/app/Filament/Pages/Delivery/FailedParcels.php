<?php

namespace App\Filament\Pages\Delivery;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FailedParcels extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Failed / Returned';

    protected static ?string $title = 'Failed / Returned Parcels';

    protected static ?string $slug = 'failed-parcels';

    protected static ?int $navigationSort = 3;
}
