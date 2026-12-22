<?php

namespace App\Filament\Pages\Marketing;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CampaignAttribution extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRays;

    protected static ?string $navigationLabel = 'Campaign Attribution';

    protected static ?string $title = 'Campaign Attribution';

    protected static ?string $slug = 'campaign-attribution';

    protected static ?int $navigationSort = 2;
}
