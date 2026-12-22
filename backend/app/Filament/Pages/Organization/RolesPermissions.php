<?php

namespace App\Filament\Pages\Organization;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class RolesPermissions extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Organization';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Roles & Permissions';

    protected static ?string $title = 'Roles & Permissions';

    protected static ?string $slug = 'roles';

    protected static ?int $navigationSort = 3;
}
