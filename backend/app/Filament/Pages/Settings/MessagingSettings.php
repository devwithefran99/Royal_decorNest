<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MessagingSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'SMS / WhatsApp';

    protected static ?string $title = 'SMS / WhatsApp Settings';

    protected static ?string $slug = 'settings/messaging';

    protected static ?int $navigationSort = 7;
}
