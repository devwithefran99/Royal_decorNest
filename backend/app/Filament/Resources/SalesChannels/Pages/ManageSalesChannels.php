<?php

namespace App\Filament\Resources\SalesChannels\Pages;

use App\Filament\Resources\SalesChannels\SalesChannelResource;
use App\Models\SalesChannel;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSalesChannels extends ManageRecords
{
    protected static string $resource = SalesChannelResource::class;

    public function getSubheading(): ?string
    {
        return 'Every place you sell. They all share one stock.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add Facebook page')
                ->modalHeading('Add Facebook page')
                ->mutateDataUsing(fn (array $data): array => [...$data, 'type' => SalesChannel::PAGE]),
        ];
    }
}
