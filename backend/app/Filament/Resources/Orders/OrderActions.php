<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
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
                ->modalDescription(fn (Order $record): string => self::advanceWarning($record).'After this it can only be delivered or returned.')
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
            self::advance(),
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
            self::delete()->iconButton(),
        ];
    }

    /** For false orders. A real order that did not work out is cancelled or returned instead. */
    private static function delete(): Action
    {
        return Action::make('delete')
            ->label('Delete order')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (Order $record): bool => OrderResource::canDelete($record))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "Delete {$record->number} for good?")
            ->modalDescription(fn (Order $record): string => '৳'.number_format($record->total).' · '.($record->customer_name ?: 'Walk-in customer').'. '
                .($record->advance ? '⚠ An advance of ৳'.number_format($record->advance).' is written on it. ' : '')
                .(in_array($record->status, OrderStatus::sold(), true) ? 'Its products go back into stock. ' : '')
                .'It also leaves the sales report. This cannot be undone.')
            ->modalSubmitActionLabel('Yes, delete it')
            ->modalCancelActionLabel('Keep order')
            ->action(function (Order $record): void {
                try {
                    app(OrderService::class)->delete($record);
                } catch (ShopRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->persistent()->send();

                    return;
                }

                Notification::make()->title("{$record->number} deleted")->success()->send();
            });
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

    /** A reminder only: staff may have agreed something else with the customer. */
    private static function advanceWarning(Order $order): string
    {
        return $order->total > OrderService::ADVANCE_OVER && $order->advance === 0
            ? '⚠ No advance is written down, and this order is over ৳'.number_format(OrderService::ADVANCE_OVER).'. '
            : '';
    }

    private static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => $record->advance ? 'Change advance' : 'Advance received')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('gray')
            // A shop sale is paid in the shop, so it has no advance
            ->visible(fn (Order $record): bool => in_array($record->status, OrderStatus::open(), true) && ! $record->channel->isShop())
            ->modalHeading(fn (Order $record): string => "Advance for {$record->number}")
            ->modalDescription(fn (Order $record): string => 'Order total ৳'.number_format($record->total).'. The rider collects the rest.')
            ->modalSubmitActionLabel('Save')
            ->modalCancelActionLabel('Go back')
            ->fillForm(fn (Order $record): array => [
                'amount' => $record->advance ?: null,
                'method' => $record->advance_method,
                'trx' => $record->advance_trx,
            ])
            ->schema([
                TextInput::make('amount')
                    ->numeric()->integer()
                    ->minValue(fn (Order $record): int => $record->advance ? 0 : 1)
                    ->maxValue(fn (Order $record): int => $record->total)
                    ->prefix('৳')
                    ->helperText(fn (Order $record): ?string => $record->advance ? 'Write 0 to remove the advance.' : null)
                    ->required(),
                ToggleButtons::make('method')
                    ->label('How did it come?')
                    ->options(PaymentMethod::class)
                    ->inline()
                    ->live()
                    ->required(),
                TextInput::make('trx')
                    ->label('Transaction number')
                    ->helperText('Optional')
                    ->maxLength(50)
                    ->autocomplete(false)
                    ->hidden(fn (Get $get): bool => in_array($get('method'), [PaymentMethod::Cash, PaymentMethod::Cash->value], true)),
            ])
            ->action(function (Order $record, array $data, Action $action): void {
                $method = $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']);

                try {
                    app(OrderService::class)->recordAdvance($record, (int) $data['amount'], $method, $data['trx'] ?? null);
                } catch (ShopRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->persistent()->send();
                    $action->halt(); // the form stays open, so nothing is typed twice
                }

                Notification::make()
                    ->title($record->advance ? 'Advance saved. Collect ৳'.number_format($record->toCollect()).' on delivery.' : 'Advance removed')
                    ->success()
                    ->send();
            });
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
