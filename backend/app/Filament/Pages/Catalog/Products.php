<?php

namespace App\Filament\Pages\Catalog;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Products extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $title = 'Products';

    protected static ?string $slug = 'products';

    protected static ?int $navigationSort = 1;
}
