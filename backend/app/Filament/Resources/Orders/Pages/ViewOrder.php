<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Order '.$this->getRecord()->number;
    }

    /** For the phone layout in theme.css, where the step buttons stay at the bottom of the screen. */
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'rd-order-page'];
    }

    protected function getHeaderActions(): array
    {
        return OrderActions::all();
    }
}
