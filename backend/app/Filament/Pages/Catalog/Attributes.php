<?php

namespace App\Filament\Pages\Catalog;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Attributes extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Attributes';

    protected static ?string $title = 'Attributes (Color, Size)';

    protected static ?string $slug = 'attributes';

    protected static ?int $navigationSort = 3;
}
