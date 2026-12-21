<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

class Overview extends Dashboard
{
    protected static ?string $title = 'Overview';

    protected static ?string $navigationLabel = 'Overview';

    /** 12-column grid, like Sneat: widgets pick 8 + 4 on large screens. */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 12];
    }
}
