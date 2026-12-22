<?php

namespace App\Filament\Pages\Sales;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Pos extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'POS';

    protected static ?string $title = 'POS (Counter Sale)';

    protected static ?string $slug = 'pos';

    protected static ?int $navigationSort = 2;
}
