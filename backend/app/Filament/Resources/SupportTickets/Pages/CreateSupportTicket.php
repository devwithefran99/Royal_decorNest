<?php

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Enums\TicketProblem;
use App\Filament\Resources\SupportTickets\Schemas\SupportTicketForm;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\ContactMessage;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateSupportTicket extends CreateRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected static ?string $title = 'New ticket';

    protected static bool $canCreateAnother = false;

    /** Opened from an order (?order=5) or a website message (?message=5): nothing has to be typed again. */
    protected function afterFill(): void
    {
        if ($order = Order::find(request()->integer('order'))) {
            $this->data = [...$this->data, 'order_id' => $order->id, ...SupportTicketForm::customerOf($order)];
        } elseif ($message = ContactMessage::find(request()->integer('message'))) {
            $this->data = [...$this->data, 'customer_name' => $message->name, 'customer_phone' => $message->phone, 'details' => $message->message, 'problem' => TicketProblem::Other->value];
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return "Ticket {$this->getRecord()->number} saved";
    }

    protected function getRedirectUrl(): string
    {
        return SupportTicketResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
