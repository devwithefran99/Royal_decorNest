<?php

namespace App\Filament\Pages\Catalog;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Categories extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Categories';

    protected static ?string $title = 'Categories';

    protected static ?string $slug = 'categories';

    protected static ?int $navigationSort = 2;
}
