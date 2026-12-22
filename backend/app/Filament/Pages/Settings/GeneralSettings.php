<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class GeneralSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'General';

    protected static ?string $title = 'General Settings';

    protected static ?string $slug = 'settings/general';

    protected static ?int $navigationSort = 1;
}
