<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Where Steadfast says a parcel is. Only Delivered changes our order; the others are shown to staff. */
enum CourierStatus: string implements HasColor, HasLabel
{
    case InReview = 'in_review';
    case Pending = 'pending';
    case Hold = 'hold';
    case DeliveredWaiting = 'delivered_approval_pending';
    case PartialWaiting = 'partial_delivered_approval_pending';
    case CancelledWaiting = 'cancelled_approval_pending';
    case UnknownWaiting = 'unknown_approval_pending';
    case Delivered = 'delivered';
    case PartialDelivered = 'partial_delivered';
    case Cancelled = 'cancelled';
    case Unknown = 'unknown';

    public function getLabel(): string
    {
        return match ($this) {
            self::InReview => 'Waiting for pickup',
            self::Pending => 'On the way',
            self::Hold => 'On hold',
            self::DeliveredWaiting => 'Delivered, being checked',
            self::PartialWaiting => 'Part delivered, being checked',
            self::CancelledWaiting => 'Not delivered, being checked',
            self::UnknownWaiting, self::Unknown => 'Ask Steadfast',
            self::Delivered => 'Delivered',
            self::PartialDelivered => 'Part delivered',
            self::Cancelled => 'Not delivered',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InReview, self::Pending => 'info',
            self::Delivered, self::DeliveredWaiting => 'success',
            self::Hold, self::PartialWaiting, self::CancelledWaiting, self::UnknownWaiting, self::Unknown => 'warning',
            self::PartialDelivered, self::Cancelled => 'danger',
        };
    }

    /** For the website, which has its own words for these. "call": the customer should talk to us. */
    public function forCustomer(): string
    {
        return match ($this) {
            self::InReview => 'waiting',
            self::Pending, self::DeliveredWaiting, self::Delivered => 'moving',
            self::Hold => 'held',
            default => 'call',
        };
    }

    /** Something is on its way back to the shop. @return array<self> */
    public static function comingBack(): array
    {
        return [self::PartialDelivered, self::Cancelled];
    }
}
