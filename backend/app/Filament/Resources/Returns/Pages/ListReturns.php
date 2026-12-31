<?php

namespace App\Filament\Resources\Returns\Pages;

use App\Filament\Resources\Returns\ReturnResource;
use App\Models\OrderReturn;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReturns extends ListRecords
{
    protected static string $resource = ReturnResource::class;

    public function getTabs(): array
    {
        return [
            'waiting' => Tab::make('Exchange to send')
                ->badge(OrderReturn::waiting()->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->waiting()),
            'done' => Tab::make('Done')
                ->modifyQueryUsing(fn (Builder $query) => $query->settled()),
            'all' => Tab::make('All'),
        ];
    }
}
