<?php

namespace App\Filament\Pages\Settings;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PaymentSettings extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyBangladeshi;

    protected static ?string $navigationLabel = 'Payment';

    protected static ?string $title = 'Payment Settings';

    protected static ?string $slug = 'settings/payment';

    protected static ?int $navigationSort = 3;
}
