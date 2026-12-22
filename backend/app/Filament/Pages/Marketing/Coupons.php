<?php

namespace App\Filament\Pages\Marketing;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Coupons extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Coupons';

    protected static ?string $title = 'Coupons';

    protected static ?string $slug = 'coupons';

    protected static ?int $navigationSort = 1;
}
