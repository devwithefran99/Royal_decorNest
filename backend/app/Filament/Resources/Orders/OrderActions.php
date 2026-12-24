<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** The steps of an order; only the ones that make sense now are shown. */
class OrderActions
{
    /** @return array<Action> */
    public static function all(): array
    {
        return [
            self::confirm(),
            self::step('ship', 'Mark shipped', Heroicon::OutlinedTruck, 'primary', [OrderStatus::Confirmed], fn (Order $o) => app(OrderService::class)->ship($o))
                ->requiresConfirmation()
                ->modalHeading(fn (Order $record): string => "Is {$record->number} on its way?")
                ->modalDescription('After this it can only be delivered or returned.')
                ->modalSubmitActionLabel('Yes, shipped')
                ->modalCancelActionLabel('Go back'),
            self::step('deliver', 'Mark delivered', Heroicon::OutlinedCheckCircle, 'success', [OrderStatus::Shipped], fn (Order $o) => app(OrderService::class)->deliver($o))
                ->requiresConfirmation()
                ->modalHeading(fn (Order $record): string => "Did the customer get {$record->number}?")
                ->modalDescription(null)
                ->modalSubmitActionLabel('Yes, delivered')
                ->modalCancelActionLabel('Go back'),
            self::step('return', 'Returned', Heroicon::OutlinedArrowUturnLeft, 'danger', [OrderStatus::Shipped, OrderStatus::Delivered],
                fn (Order $o, array $data) => app(OrderService::class)->return($o, $data['damaged'] ?? []))
                ->outlined()
                ->modalHeading('Whole order came back?')
                ->modalDescription('Good products go back into stock.')
                ->modalSubmitActionLabel('Yes, returned')
                ->schema([
                    CheckboxList::make('damaged')
                        ->label('Tick anything damaged. It will not go back into stock.')
                        ->options(fn (Order $record): array => $record->items
                            ->mapWithKeys(fn (OrderItem $i): array => [$i->id => "{$i->product_name} ({$i->variant_name}) × {$i->quantity}"])->all()),
                ]),
            self::cancel(),
        ];
    }

    /** In the order list. @return array<Action> */
    public static function forList(): array
    {
        return [
            self::confirm()->button(),
            self::cancel()
                ->label('Cancel')
                ->button()
                ->modalHeading(fn (Order $record): string => "Cancel {$record->number}?"),
        ];
    }

    private static function confirm(): Action
    {
        return self::step('confirm', 'Confirm', Heroicon::OutlinedCheck, 'success', [OrderStatus::Pending], fn (Order $o) => app(OrderService::class)->confirm($o))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "Confirm {$record->number}?")
            ->modalDescription('Its products come out of stock.')
            ->modalSubmitActionLabel('Yes, confirm')
            ->modalCancelActionLabel('Go back');
    }

    private static function cancel(): Action
    {
        return self::step('cancel', 'Cancel order', Heroicon::OutlinedXMark, 'danger', [OrderStatus::Pending, OrderStatus::Confirmed], fn (Order $o) => app(OrderService::class)->cancel($o))
            ->outlined()
            ->requiresConfirmation()
            ->modalDescription('Any stock this order took goes back.')
            ->modalSubmitActionLabel('Yes, cancel it')
            ->modalCancelActionLabel('Keep order');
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
