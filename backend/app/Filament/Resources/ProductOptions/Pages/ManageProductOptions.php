<?php

namespace App\Filament\Resources\ProductOptions\Pages;

use App\Filament\Resources\ProductOptions\ProductOptionResource;
use App\Models\ProductOption;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageProductOptions extends ManageRecords
{
    protected static string $resource = ProductOptionResource::class;

    public function getSubheading(): ?string
    {
        return 'The colours and sizes to choose from when adding a product.';
    }

    /** The open tab decides what is being added. */
    public function type(): string
    {
        return $this->activeTab === ProductOption::SIZE ? ProductOption::SIZE : ProductOption::COLOR;
    }

    public function getTabs(): array
    {
        return [
            ProductOption::COLOR => Tab::make('Colours')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', ProductOption::COLOR)),
            ProductOption::SIZE => Tab::make('Sizes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', ProductOption::SIZE)),
        ];
    }

    protected function getHeaderActions(): array
    {
        $label = fn (): string => $this->type() === ProductOption::SIZE ? 'Add size' : 'Add colour';

        return [
            CreateAction::make()
                ->label($label)
                ->modalHeading($label)
                ->mutateDataUsing(fn (array $data): array => [...$data, 'type' => $this->type()]),
        ];
    }
}
