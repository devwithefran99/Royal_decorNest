<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    public function getSubheading(): ?string
    {
        return 'Messages sent from the website’s Contact page.';
    }

    public function getTabs(): array
    {
        $count = fn (string $status): ?int => ContactMessage::query()->where('status', $status)->count() ?: null;

        return [
            'new' => Tab::make('New')
                ->badge($count(ContactMessage::NEW))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ContactMessage::NEW)),
            'read' => Tab::make('Waiting for reply')
                ->badge($count(ContactMessage::READ))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ContactMessage::READ)),
            'replied' => Tab::make('Replied')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ContactMessage::REPLIED)),
            'all' => Tab::make('All'),
        ];
    }

    /** Open on the inbox when there is something new, otherwise show everything. */
    public function getDefaultActiveTab(): string|int|null
    {
        return ContactMessage::query()->unread()->exists() ? 'new' : 'all';
    }
}
