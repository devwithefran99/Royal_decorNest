<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

class Overview extends Dashboard
{
    protected static ?string $title = 'Overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Overview';

    /** 12-column grid, like Sneat: widgets pick 8 + 4 on large screens. */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 12];
    }
}
