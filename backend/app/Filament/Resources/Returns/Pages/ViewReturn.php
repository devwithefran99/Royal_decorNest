<?php

namespace App\Filament\Resources\Returns\Pages;

use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Returns\ReturnResource;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewReturn extends ViewRecord
{
    protected static string $resource = ReturnResource::class;

    public function getTitle(): string
    {
        return 'Return of '.$this->getRecord()->order->number;
    }

    /** Same phone layout as an order: the buttons stay at the bottom of the screen. */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'rd-order-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            // Also after "return only": the customer may change their mind
            Action::make('replace')
                ->label('Send exchange')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color(fn (OrderReturn $record): string => $record->waitsForReplacement() ? 'primary' : 'gray')
                ->visible(fn (OrderReturn $record): bool => ! $record->replacement())
                ->url(fn (OrderReturn $record): string => OrderResource::getUrl('create', ['return' => $record->id])),
            Action::make('withoutExchange')
                ->label('No exchange')
                ->icon(Heroicon::OutlinedXMark)
                ->color('gray')
                ->visible(fn (OrderReturn $record): bool => $record->waitsForReplacement())
                ->requiresConfirmation()
                ->modalHeading('The customer wants no other product?')
                ->modalDescription('It stays a return only.')
                ->modalSubmitActionLabel('Yes, return only')
                ->modalCancelActionLabel('Go back')
                ->action(function (OrderReturn $record): void {
                    try {
                        app(ReturnService::class)->withoutExchange($record);
                    } catch (ShopRuleException $e) {
                        Notification::make()->title($e->getMessage())->danger()->persistent()->send();

                        return;
                    }

                    Notification::make()->title('Saved as return only')->success()->send();
                }),
        ];
    }
}
