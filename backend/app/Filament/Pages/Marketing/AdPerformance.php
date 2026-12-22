<?php

namespace App\Filament\Pages\Marketing;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class AdPerformance extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $navigationLabel = 'Ad Performance';

    protected static ?string $title = 'Ad Performance';

    protected static ?string $slug = 'ad-performance';

    protected static ?int $navigationSort = 3;
}
