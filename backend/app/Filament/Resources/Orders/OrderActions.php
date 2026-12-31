<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReturnReason;
use App\Enums\ReturnWish;
use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Returns\ReturnResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use App\Services\ReturnService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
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
            CourierActions::send(),
            CourierActions::check(),
            // For parcels carried by hand
            self::step('ship', 'Mark shipped', Heroicon::OutlinedTruck, 'gray', [OrderStatus::Confirmed], fn (Order $o) => app(OrderService::class)->ship($o))
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::Confirmed && ! $record->isBeingSent())
                ->requiresConfirmation()
                ->modalHeading(fn (Order $record): string => "Is {$record->number} on its way?")
                ->modalDescription(fn (Order $record): string => self::advanceWarning($record).'After this it can only be delivered or returned.')
                ->modalSubmitActionLabel('Yes, shipped')
                ->modalCancelActionLabel('Go back'),
            self::step('deliver', 'Mark delivered', Heroicon::OutlinedCheckCircle, 'success', [OrderStatus::Shipped], fn (Order $o) => app(OrderService::class)->deliver($o))
                // Steadfast says it for its own parcels; a super admin can correct that
                ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped
                    && (! $record->isWithCourier() || (bool) auth('admin')->user()?->isSuperAdmin()))
                ->requiresConfirmation()
                ->modalHeading(fn (Order $record): string => "Did the customer get {$record->number}?")
                ->modalDescription('After this nothing can be returned or exchanged. If the customer gave something back to the rider, use “Return / exchange” instead.')
                ->modalSubmitActionLabel('Yes, delivered')
                ->modalCancelActionLabel('Go back'),
            self::return(),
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
                .($record->returns->isNotEmpty() ? '⚠ Its returns are deleted too. ' : '')
                .($record->isWithCourier() ? '⚠ Its parcel stays at Steadfast. ' : '')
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
            ->modalDescription(function (Order $record): string {
                $past = $record->pastDeliveries();

                return ($past ? ($past['risky'] ? "⚠ {$past['text']}. Think about asking for the delivery charge in advance. " : "{$past['text']}. ") : '').'Its products come out of stock.';
            })
            ->modalSubmitActionLabel('Yes, confirm')
            ->modalCancelActionLabel('Go back');
    }

    /** A reminder only: staff may have agreed something else with the customer. */
    public static function advanceWarning(Order $order): string
    {
        return $order->total > OrderService::ADVANCE_OVER && $order->advance === 0 && $order->exchange_credit === 0
            ? '⚠ No advance is written down, and this order is over ৳'.number_format(OrderService::ADVANCE_OVER).'. '
            : '';
    }

    /** What the rider took back. An exchange is made on the return's own page, in the next step. */
    private static function return(): Action
    {
        return Action::make('return')
            ->label('Return / exchange')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->outlined()
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
            ->modalHeading(fn (Order $record): string => "What came back from {$record->number}?")
            ->modalDescription(fn (Order $record): string => ($record->isWithCourier() ? 'Save this when the parcel is back in the shop. ' : '').'Only what the customer gave to the rider. Write 0 for what they kept and paid for.')
            ->modalSubmitActionLabel('Save return')
            ->modalCancelActionLabel('Go back')
            // The whole parcel, until staff write less
            ->fillForm(fn (Order $record): array => [
                'items' => $record->items->mapWithKeys(fn (OrderItem $item): array => [$item->id => ['quantity' => $item->quantity, 'damaged' => 0]])->all(),
            ])
            ->schema(fn (Order $record): array => [
                ...$record->items->map(fn (OrderItem $item): Fieldset => Fieldset::make(
                    $item->product_name.($item->variant_name === 'Standard' ? '' : " ({$item->variant_name})"))
                    ->columns(['default' => 2])
                    ->schema([
                        TextInput::make("items.{$item->id}.quantity")
                            ->label("Came back (of {$item->quantity})")
                            ->validationAttribute('quantity')
                            ->numeric()->integer()->minValue(0)->maxValue($item->quantity)
                            ->required(),
                        TextInput::make("items.{$item->id}.damaged")
                            ->label('Damaged')
                            ->validationAttribute('damaged')
                            ->numeric()->integer()->minValue(0)
                            ->maxValue(fn (Get $get): int => (int) $get("items.{$item->id}.quantity"))
                            ->required(),
                    ]))->all(),
                ToggleButtons::make('reason')
                    ->label('Why?')
                    ->options(ReturnReason::class)
                    ->inline()
                    ->required(),
                ToggleButtons::make('wants')
                    ->label('What does the customer want?')
                    ->options(ReturnWish::class)
                    ->inline()
                    ->required(),
                TextInput::make('note')->placeholder('Optional')->maxLength(500),
            ])
            ->action(function (Order $record, array $data, Action $action): void {
                $reason = $data['reason'] instanceof ReturnReason ? $data['reason'] : ReturnReason::from($data['reason']);
                $wants = $data['wants'] instanceof ReturnWish ? $data['wants'] : ReturnWish::from($data['wants']);

                try {
                    $return = app(ReturnService::class)->create($record, $data['items'] ?? [], $reason, $wants, $data['note'] ?? null);
                } catch (ShopRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->persistent()->send();
                    $action->halt();
                }

                Notification::make()->title("Return of {$record->number} saved")->success()->send();
                $action->redirect(ReturnResource::getUrl('view', ['record' => $return]));
            });
    }

    private static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => $record->advance ? 'Change advance' : 'Advance received')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('gray')
            // A shop sale is paid in the shop, so it has no advance
            ->visible(fn (Order $record): bool => in_array($record->status, OrderStatus::open(), true) && ! $record->channel->isShop() && ! $record->isBeingSent())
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
                    ->maxValue(fn (Order $record): int => $record->total - $record->exchange_credit)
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
            ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::Pending, OrderStatus::Confirmed], true) && ! $record->isBeingSent())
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
