<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** What the customer wants for a returned product. There are no refunds. */
enum ReturnWish: string implements HasLabel
{
    case Exchange = 'exchange';
    case ReturnOnly = 'return';

    public function getLabel(): string
    {
        return $this === self::Exchange ? 'Exchange' : 'Return only';
    }
}
