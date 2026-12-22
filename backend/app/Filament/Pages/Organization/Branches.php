<?php

namespace App\Filament\Pages\Organization;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Branches extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Organization';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Branches';

    protected static ?string $title = 'Branches';

    protected static ?string $slug = 'branches';

    protected static ?int $navigationSort = 1;
}
