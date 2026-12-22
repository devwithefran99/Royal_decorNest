<?php

namespace App\Filament\Pages\Finance;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CashAccounts extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'Cash Accounts';

    protected static ?string $title = 'Cash Accounts';

    protected static ?string $slug = 'cash-accounts';

    protected static ?int $navigationSort = 4;
}
