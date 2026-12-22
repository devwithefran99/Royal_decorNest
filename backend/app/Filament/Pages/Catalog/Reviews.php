<?php

namespace App\Filament\Pages\Catalog;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Reviews extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Reviews';

    protected static ?string $title = 'Reviews';

    protected static ?string $slug = 'reviews';

    protected static ?int $navigationSort = 4;
}
