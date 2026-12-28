<?php

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\SupportTicket;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListSupportTickets extends ListRecords
{
    protected static string $resource = SupportTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New ticket')->icon(Heroicon::Plus)];
    }

    public function getTabs(): array
    {
        $me = auth('admin')->id();

        return [
            'open' => Tab::make('Open')
                ->badge(SupportTicket::open()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()),
            'mine' => Tab::make('Mine')
                ->badge(SupportTicket::open()->where('assigned_to', $me)->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()->where('assigned_to', $me)),
            'solved' => Tab::make('Solved')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('solved_at')),
            'all' => Tab::make('All'),
        ];
    }
}
