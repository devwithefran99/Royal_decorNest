<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** What money was spent on. Buying products is not here: their buy price already comes off the profit. */
enum ExpenseCategory: string implements HasLabel
{
    case Rent = 'rent';
    case Salary = 'salary';
    case Ads = 'ads';
    case Packaging = 'packaging';
    case Transport = 'transport';
    case Bills = 'bills';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Rent => 'Shop rent',
            self::Salary => 'Salary',
            self::Ads => 'Ads',
            self::Packaging => 'Packaging',
            self::Transport => 'Transport / courier',
            self::Bills => 'Bills (electricity, internet)',
            self::Other => 'Other',
        };
    }
}
