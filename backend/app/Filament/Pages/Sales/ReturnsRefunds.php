<?php

namespace App\Filament\Pages\Sales;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ReturnsRefunds extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?string $navigationLabel = 'Returns & Refunds';

    protected static ?string $title = 'Returns & Refunds';

    protected static ?string $slug = 'returns';

    protected static ?int $navigationSort = 3;
}
