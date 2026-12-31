<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Services\CourierService;
use App\Services\Steadfast;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Sending orders to Steadfast and asking about them. Hidden until the keys are set. */
class CourierActions
{
    public static function canBeSent(Order $order): bool
    {
        return $order->status === OrderStatus::Confirmed && $order->courier_claimed_at === null && ! $order->channel->isShop();
    }

    public static function send(): Action
    {
        return Action::make('sendToCourier')
            ->label('Send to Steadfast')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (Order $record): bool => app(Steadfast::class)->hasKeys() && self::canBeSent($record))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "Send {$record->number} to Steadfast?")
            ->modalDescription(fn (Order $record): string => OrderActions::advanceWarning($record).'The rider collects ৳'.number_format($record->toCollect()).'. After this the order cannot be cancelled here.')
            ->modalSubmitActionLabel('Yes, send it')
            ->modalCancelActionLabel('Go back')
            ->action(function (Order $record): void {
                self::run([$record->id]);
                $record->refresh();
            });
    }

    public static function sendMany(): BulkAction
    {
        return BulkAction::make('sendToCourier')
            ->label('Send to Steadfast')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (): bool => app(Steadfast::class)->hasKeys())
            ->requiresConfirmation()
            ->modalHeading(fn (Collection $records): string => 'Send '.$records->count().' '.($records->count() === 1 ? 'order' : 'orders').' to Steadfast?')
            ->modalDescription(function (Collection $records): string {
                $noAdvance = $records->filter(fn (Order $order): bool => OrderActions::advanceWarning($order) !== '')->pluck('number');

                return ($noAdvance->isEmpty() ? '' : '⚠ Large orders without an advance: '.$noAdvance->implode(', ').'. ')
                    .'The riders collect ৳'.number_format($records->sum(fn (Order $order): int => $order->toCollect())).' in all. After this they cannot be cancelled here.';
            })
            ->modalSubmitActionLabel('Yes, send them')
            ->modalCancelActionLabel('Go back')
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records) => self::run($records->pluck('id')->all()));
    }

    public static function check(): Action
    {
        return Action::make('checkCourier')
            ->label('Check now')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (Order $record): bool => app(Steadfast::class)->hasKeys() && $record->courier_claimed_at !== null
                && in_array($record->status, [OrderStatus::Confirmed, OrderStatus::Shipped], true))
            ->action(function (Order $record): void {
                try {
                    app(CourierService::class)->check($record);
                } catch (ShopRuleException $e) {
                    Notification::make()->title($e->getMessage())->danger()->persistent()->send();

                    return;
                }

                Notification::make()->title($record->isWithCourier() ? "Steadfast: {$record->courierLabel()}" : 'Steadfast does not know this parcel yet')->success()->send();
            });
    }

    /** @param array<int> $ids */
    private static function run(array $ids): void
    {
        try {
            $result = app(CourierService::class)->send($ids);
        } catch (ShopRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->persistent()->send();

            return;
        }

        if ($sent = count($result['sent'])) {
            Notification::make()->title($sent === 1 ? "{$result['sent'][0]} sent to Steadfast" : "{$sent} orders sent to Steadfast")->success()->send();
        }
        if ($result['failed']) {
            Notification::make()
                ->title(count($result['failed']) === 1 ? '1 order was not sent' : count($result['failed']).' orders were not sent')
                ->body(collect($result['failed'])->map(fn (string $why, string $number): string => e("{$number}: {$why}"))->implode('<br>'))
                ->danger()->persistent()->send();
        }
        if ($result['unsure']) {
            Notification::make()
                ->title('Steadfast did not answer clearly')
                ->body(e(implode(', ', $result['unsure']).': this may have arrived. Do not send it by hand; it is checked again within about an hour.'))
                ->warning()->persistent()->send();
        }
    }
}
