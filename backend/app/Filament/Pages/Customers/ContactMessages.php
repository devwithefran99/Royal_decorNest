<?php

namespace App\Filament\Pages\Customers;

use App\Filament\PlaceholderPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ContactMessages extends PlaceholderPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Contact Messages';

    protected static ?string $title = 'Contact Messages';

    protected static ?string $slug = 'contact-messages';

    protected static ?int $navigationSort = 3;
}
