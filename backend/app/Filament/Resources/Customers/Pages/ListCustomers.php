<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    public function getSubheading(): ?string
    {
        return 'Website accounts, and customers staff added with an order.';
    }

    /** Quick filters above the list; thumb-friendly on phones. */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(Customer::query()->count()),
            'new' => Tab::make('New this week')
                ->badge(Customer::query()->where('created_at', '>=', now()->subDays(7))->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('created_at', '>=', now()->subDays(7))),
            'manual' => Tab::make('Manual')
                ->badge(Customer::query()->where('is_manual', true)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_manual', true)),
            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->active()),
            'blocked' => Tab::make('Blocked')
                ->badge(Customer::query()->blocked()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->blocked()),
        ];
    }
}
