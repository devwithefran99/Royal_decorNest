<?php

namespace App\Filament\Resources\Stock\Pages;

use App\Filament\Resources\Stock\StockActions;
use App\Filament\Resources\Stock\StockResource;
use Filament\Resources\Pages\ViewRecord;

class ViewStock extends ViewRecord
{
    protected static string $resource = StockResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->product->name;
    }

    protected function getHeaderActions(): array
    {
        return array_map(
            // Show the new line in the history below straight away
            fn ($action) => $action->after(fn () => $this->dispatch('stock-changed')),
            [StockActions::add(), StockActions::remove(), StockActions::count()],
        );
    }
}
