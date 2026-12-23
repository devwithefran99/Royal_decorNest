<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Why a stock number changed. */
enum StockReason: string implements HasLabel
{
    case Opening = 'opening';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Cancel = 'cancel';
    case Return = 'return';
    case Damage = 'damage';
    case Lost = 'lost';
    case Adjustment = 'adjustment';

    public function getLabel(): string
    {
        return match ($this) {
            self::Opening => 'Opening stock',
            self::Purchase => 'New stock',
            self::Sale => 'Sold',
            self::Cancel => 'Order cancelled',
            self::Return => 'Returned',
            self::Damage => 'Damaged',
            self::Lost => 'Lost',
            self::Adjustment => 'Count corrected',
        };
    }
}
