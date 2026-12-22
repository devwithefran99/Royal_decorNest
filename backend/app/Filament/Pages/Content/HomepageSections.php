<?php

namespace App\Filament\Pages\Content;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class HomepageSections extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Homepage Sections';

    protected static ?string $title = 'Homepage Sections';

    protected static ?string $slug = 'homepage-sections';

    protected static ?int $navigationSort = 2;
}
