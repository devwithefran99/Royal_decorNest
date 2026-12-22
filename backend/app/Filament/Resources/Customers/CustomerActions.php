<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Customer actions shared by the list rows and the profile page. */
class CustomerActions
{
    public static function call(): Action
    {
        return Action::make('call')
            ->label('Call')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->url(fn (Customer $record): string => 'tel:'.$record->phone)
            ->visible(fn (Customer $record): bool => filled($record->phone));
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Customer $record): string => 'https://wa.me/'.Phone::toInternational($record->phone), shouldOpenInNewTab: true)
            ->visible(fn (Customer $record): bool => filled($record->phone));
    }

    public static function block(): Action
    {
        return Action::make('block')
            ->label('Block')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (Customer $record): string => "Block {$record->name}?")
            ->modalDescription('They will be signed out and cannot sign in again until you unblock them. Nothing is deleted.')
            ->modalSubmitActionLabel('Yes, block')
            ->schema([
                Textarea::make('reason')
                    ->label('Reason (only admins see this)')
                    ->placeholder('e.g. Fake orders, abusive calls…')
                    ->rows(2)
                    ->maxLength(255),
            ])
            ->action(function (Customer $record, array $data): void {
                $record->block($data['reason'] ?? null);

                Notification::make()->title("{$record->name} is blocked")->success()->send();
            })
            ->visible(fn (Customer $record): bool => ! $record->isBlocked());
    }

    public static function unblock(): Action
    {
        return Action::make('unblock')
            ->label('Unblock')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(fn (Customer $record): string => "Unblock {$record->name}?")
            ->modalDescription('They will be able to sign in again.')
            ->modalSubmitActionLabel('Yes, unblock')
            ->action(function (Customer $record): void {
                $record->unblock();

                Notification::make()->title("{$record->name} can sign in again")->success()->send();
            })
            ->visible(fn (Customer $record): bool => $record->isBlocked());
    }
}
