<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use SavesKinds;

    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->takeKinds($data);
    }

    protected function afterCreate(): void
    {
        $this->saveKinds();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl();
    }
}
