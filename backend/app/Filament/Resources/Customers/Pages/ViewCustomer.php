<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerActions;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        return 'Customer since '.$this->getRecord()->created_at->format('j M Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            CustomerActions::call(),
            CustomerActions::whatsapp(),
            CustomerActions::block(),
            CustomerActions::unblock(),
        ];
    }
}
