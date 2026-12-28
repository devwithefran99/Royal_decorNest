<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageActions;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Opening a new message marks it read
        $this->getRecord()->markRead(Filament::auth()->id());
    }

    public function getTitle(): string
    {
        return 'Message from '.$this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->created_at->format('j M Y, g:i A').' · '.$this->getRecord()->created_at->diffForHumans();
    }

    protected function getHeaderActions(): array
    {
        return [
            ContactMessageActions::whatsapp(),
            ContactMessageActions::call(),
            ContactMessageActions::markReplied(),
            ActionGroup::make([
                ContactMessageActions::email(),
                ContactMessageActions::makeTicket(),
                ContactMessageActions::note(),
                ContactMessageActions::markNew(),
            ])->icon(Heroicon::EllipsisVertical)->label('More')->button()->color('gray'),
        ];
    }
}
