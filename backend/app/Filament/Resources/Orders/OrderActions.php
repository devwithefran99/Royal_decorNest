<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use App\Support\Phone;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Buttons on the order page; only the steps that make sense now are shown. */
class OrderActions
{
    /** @return array<Action> */
    public static function all(): array
    {
        return [
            self::step('confirm', 'Confirm', Heroicon::OutlinedCheck, 'success', [OrderStatus::Pending], fn (Order $o) => app(OrderService::class)->confirm($o)),
            self::step('ship', 'Mark shipped', Heroicon::OutlinedTruck, 'primary', [OrderStatus::Confirmed], fn (Order $o) => app(OrderService::class)->ship($o)),
            self::step('deliver', 'Mark delivered', Heroicon::OutlinedCheckCircle, 'success', [OrderStatus::Shipped], fn (Order $o) => app(OrderService::class)->deliver($o)),
            Action::make('call')
                ->icon(Heroicon::OutlinedPhone)
                ->color('gray')
                ->url(fn (Order $record): string => 'tel:'.$record->customer_phone)
                ->visible(fn (Order $record): bool => filled($record->customer_phone)),
            Action::make('whatsapp')
                ->label('WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('gray')
                ->url(fn (Order $record): string => 'https://wa.me/'.Phone::toInternational($record->customer_phone), shouldOpenInNewTab: true)
                ->visible(fn (Order $record): bool => filled($record->customer_phone)),
            self::step('return', 'Returned', Heroicon::OutlinedArrowUturnLeft, 'danger', [OrderStatus::Shipped, OrderStatus::Delivered],
                fn (Order $o, array $data) => app(OrderService::class)->return($o, $data['damaged'] ?? []))
                ->modalHeading('Whole order came back?')
                ->modalDescription('Good products go back into stock.')
                ->modalSubmitActionLabel('Yes, returned')
                ->schema([
                    CheckboxList::make('damaged')
                        ->label('Tick anything damaged. It will not go back into stock.')
                        ->options(fn (Order $record): array => $record->items
                            ->mapWithKeys(fn (OrderItem $i): array => [$i->id => "{$i->product_name} ({$i->variant_name}) × {$i->quantity}"])->all()),
                ]),
            self::step('cancel', 'Cancel order', Heroicon::OutlinedXMark, 'danger', [OrderStatus::Pending, OrderStatus::Confirmed], fn (Order $o) => app(OrderService::class)->cancel($o))
                ->requiresConfirmation()
                ->modalDescription('Any stock this order took goes back.')
                ->modalSubmitActionLabel('Yes, cancel it')
                ->modalCancelActionLabel('Keep order'),
        ];
    }

    /** @param array<OrderStatus> $from */
    private static function step(string $name, string $label, Heroicon $icon, string $color, array $from, Closure $work): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (Order $record): bool => in_array($record->status, $from, true))
            ->action(function (Order $record, array $data) use ($work): void {
                try {
                    $work($record, $data);
                } catch (ShopRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->persistent()->send();
                    $record->refresh();

                    return;
                }

                Notification::make()->title("{$record->number}: {$record->status->getLabel()}")->success()->send();
            });
    }
}
