<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Pending → Confirmed (stock taken) → Shipped → Delivered. */
enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed, self::Shipped => 'info',
            self::Delivered => 'success',
            self::Cancelled, self::Returned => 'danger',
        };
    }

    /** Still on its way to the customer, so an advance can be written down. @return array<self> */
    public static function open(): array
    {
        return [self::Pending, self::Confirmed, self::Shipped];
    }

    /** Orders that count as a sale. @return array<self> */
    public static function sold(): array
    {
        return [self::Confirmed, self::Shipped, self::Delivered];
    }
}
