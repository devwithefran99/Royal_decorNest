<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReturnReason: string implements HasColor, HasLabel
{
    case Damaged = 'damaged';
    case WrongItem = 'wrong_item';
    case ChangedMind = 'changed_mind';
    case Refused = 'refused';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Damaged => 'Damaged',
            self::WrongItem => 'Wrong product',
            self::ChangedMind => 'Changed mind',
            self::Refused => 'Refused or not reached',
            self::Other => 'Other',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Damaged, self::WrongItem => 'danger',
            self::ChangedMind, self::Refused => 'warning',
            self::Other => 'gray',
        };
    }

    /** Then the customer does not pay delivery again for the replacement. */
    public function isOurFault(): bool
    {
        return in_array($this, [self::Damaged, self::WrongItem], true);
    }
}
