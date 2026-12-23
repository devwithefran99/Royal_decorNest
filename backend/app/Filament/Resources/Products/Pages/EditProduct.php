<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** The buy price is hidden on the model; only the super admin gets it back. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (auth('admin')->user()?->isSuperAdmin()) {
            $data['buy_price'] = $this->getRecord()->buy_price;
        }

        return $data;
    }
}
