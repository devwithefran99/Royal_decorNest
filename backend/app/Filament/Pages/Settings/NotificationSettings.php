<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class NotificationSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static ?string $navigationLabel = 'Notifications';

    protected static ?string $title = 'Notification Settings';

    protected static ?string $slug = 'settings/notifications';

    protected static ?int $navigationSort = 6;
}
