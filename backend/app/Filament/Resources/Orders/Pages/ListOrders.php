<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New order')->icon(Heroicon::Plus)];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')];

        foreach (OrderStatus::cases() as $status) {
            // Badges only on steps that still need work
            $open = in_array($status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Shipped], true);

            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge($open ? (Order::where('status', $status)->count() ?: null) : null)
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
