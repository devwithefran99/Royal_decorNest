<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\ContactMessage;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Reply and status actions for a contact message. */
class ContactMessageActions
{
    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (ContactMessage $record): string => 'https://wa.me/'.Phone::toInternational($record->phone)
                .'?text='.rawurlencode("Hi {$record->name}, thank you for contacting Royal DecorNest. "), shouldOpenInNewTab: true);
    }

    public static function call(): Action
    {
        return Action::make('call')
            ->label('Call')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->url(fn (ContactMessage $record): string => 'tel:'.$record->phone);
    }

    public static function email(): Action
    {
        return Action::make('email')
            ->label('Reply by email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->url(fn (ContactMessage $record): string => 'mailto:'.$record->email
                .'?subject='.rawurlencode('Re: your message to Royal DecorNest'))
            ->visible(fn (ContactMessage $record): bool => filled($record->email));
    }

    public static function markReplied(): Action
    {
        return Action::make('markReplied')
            ->label('Mark replied')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->action(function (ContactMessage $record): void {
                $record->markReplied(Filament::auth()->id());

                Notification::make()->title('Marked as replied')->success()->send();
            })
            ->visible(fn (ContactMessage $record): bool => ! $record->isReplied());
    }

    public static function markNew(): Action
    {
        return Action::make('markNew')
            ->label('Mark as unread')
            ->icon(Heroicon::OutlinedEnvelope)
            ->action(function (ContactMessage $record): void {
                $record->markNew();

                Notification::make()->title('Moved back to New')->success()->send();
            })
            ->visible(fn (ContactMessage $record): bool => ! $record->isNew());
    }

    /** For a complaint that must be followed until it is solved. */
    public static function makeTicket(): Action
    {
        return Action::make('makeTicket')
            ->label('Make a ticket')
            ->icon(Heroicon::OutlinedLifebuoy)
            ->url(fn (ContactMessage $record): string => SupportTicketResource::getUrl('create', ['message' => $record->id]));
    }

    public static function note(): Action
    {
        return Action::make('note')
            ->label(fn (ContactMessage $record): string => filled($record->admin_note) ? 'Edit note' : 'Add note')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading('Internal note')
            ->modalDescription('Only admins see this, e.g. what you told the customer.')
            ->fillForm(fn (ContactMessage $record): array => ['admin_note' => $record->admin_note])
            ->schema([
                Textarea::make('admin_note')->hiddenLabel()->rows(4)->maxLength(2000),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                $record->forceFill(['admin_note' => $data['admin_note'] ?: null])->save();

                Notification::make()->title('Note saved')->success()->send();
            });
    }
}
