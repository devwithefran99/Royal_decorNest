<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCoupons extends ManageRecords
{
    protected static string $resource = CouponResource::class;

    public function getSubheading(): ?string
    {
        return 'Codes customers type at the website checkout.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add coupon')];
    }
}
