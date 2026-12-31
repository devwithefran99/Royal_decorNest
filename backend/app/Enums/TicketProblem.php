<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TicketProblem: string implements HasColor, HasLabel
{
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case Late = 'late';
    case Refund = 'refund';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Damaged => 'Damaged',
            self::WrongItem => 'Wrong product',
            self::Late => 'Late delivery',
            self::Refund => 'Return or exchange',
            self::Other => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Damaged, self::WrongItem => 'danger',
            self::Late, self::Refund => 'warning',
            self::Other => 'gray',
        };
    }
}
