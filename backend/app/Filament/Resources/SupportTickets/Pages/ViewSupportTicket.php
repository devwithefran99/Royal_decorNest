<?php

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\SupportTicket;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    public function getTitle(): string
    {
        return 'Ticket '.$this->getRecord()->number;
    }

    /** Same phone layout as an order: the buttons stay at the bottom of the screen. */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'rd-order-page', 'rd-ticket-page'];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('solve')
                ->label('Solved')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (SupportTicket $record): bool => $record->isOpen())
                ->modalHeading(fn (SupportTicket $record): string => "Is {$record->number} solved?")
                ->modalSubmitActionLabel('Yes, solved')
                ->schema([self::text('What did you do?', 'e.g. Sent a new vase')->required()])
                ->action(function (SupportTicket $record, array $data): void {
                    $record->solve($data['text']);
                    Notification::make()->title("{$record->number} is solved")->success()->send();
                }),
            Action::make('reopen')
                ->label('Open again')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->visible(fn (SupportTicket $record): bool => ! $record->isOpen())
                ->modalHeading(fn (SupportTicket $record): string => "Open {$record->number} again?")
                ->modalSubmitActionLabel('Yes, open it')
                ->schema([self::text('Why?', 'Optional')])
                ->action(function (SupportTicket $record, array $data): void {
                    $record->reopen($data['text'] ?? null);
                    Notification::make()->title("{$record->number} is open again")->success()->send();
                }),
            Action::make('addNote')
                ->label('Add note')
                ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                ->color('gray')
                ->modalDescription('Only staff see this.')
                ->modalSubmitActionLabel('Save note')
                ->schema([self::text('Note', 'e.g. Called, will send a photo tonight')->required()])
                ->action(function (SupportTicket $record, array $data): void {
                    $record->addNote($data['text']);
                    Notification::make()->title('Note saved')->success()->send();
                }),
            EditAction::make()
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->modalHeading(fn (SupportTicket $record): string => "Edit {$record->number}"),
        ];
    }

    private static function text(string $label, string $placeholder): Textarea
    {
        return Textarea::make('text')->label($label)->placeholder($placeholder)->rows(3)->maxLength(1000);
    }
}
