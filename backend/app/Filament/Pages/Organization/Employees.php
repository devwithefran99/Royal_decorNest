<?php

namespace App\Filament\Pages\Organization;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Employees extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Organization';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Employees';

    protected static ?string $title = 'Employees';

    protected static ?string $slug = 'employees';

    protected static ?int $navigationSort = 2;
}
