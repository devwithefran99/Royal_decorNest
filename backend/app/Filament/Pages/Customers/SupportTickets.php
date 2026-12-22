<?php

namespace App\Filament\Pages\Customers;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SupportTickets extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $navigationLabel = 'Support Tickets';

    protected static ?string $title = 'Support Tickets';

    protected static ?string $slug = 'tickets';

    protected static ?int $navigationSort = 2;
}
