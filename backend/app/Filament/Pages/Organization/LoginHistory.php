<?php

namespace App\Filament\Pages\Organization;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class LoginHistory extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Organization';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Login History';

    protected static ?string $title = 'Login History';

    protected static ?string $slug = 'login-history';

    protected static ?int $navigationSort = 5;
}
