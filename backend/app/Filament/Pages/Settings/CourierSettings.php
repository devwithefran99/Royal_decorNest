<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CourierSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $navigationLabel = 'Courier';

    protected static ?string $title = 'Courier Settings';

    protected static ?string $slug = 'settings/courier';

    protected static ?int $navigationSort = 4;
}
