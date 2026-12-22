<?php

namespace App\Filament\Pages\Delivery;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CodReconciliation extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'COD Reconciliation';

    protected static ?string $title = 'COD Reconciliation';

    protected static ?string $slug = 'cod-reconciliation';

    protected static ?int $navigationSort = 2;
}
