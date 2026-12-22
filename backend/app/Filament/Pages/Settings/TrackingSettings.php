<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class TrackingSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?string $navigationLabel = 'Tracking IDs';

    protected static ?string $title = 'Tracking IDs';

    protected static ?string $slug = 'settings/tracking';

    protected static ?int $navigationSort = 5;
}
