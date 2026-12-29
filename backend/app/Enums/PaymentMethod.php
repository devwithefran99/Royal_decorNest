<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** How a customer sent an advance. */
enum PaymentMethod: string implements HasLabel
{
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';
    case Bank = 'bank';
    case Cash = 'cash';

    public function getLabel(): string
    {
        return $this === self::Bkash ? 'bKash' : ucfirst($this->value);
    }
}
