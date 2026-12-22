<?php

namespace App\Filament\Pages\Finance;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SupplierPayments extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Supplier Payments';

    protected static ?string $title = 'Supplier Payments';

    protected static ?string $slug = 'supplier-payments';

    protected static ?int $navigationSort = 3;
}
