<?php

namespace App\Filament\Pages\Content;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Banners extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Banners';

    protected static ?string $title = 'Banners';

    protected static ?string $slug = 'banners';

    protected static ?int $navigationSort = 1;
}
