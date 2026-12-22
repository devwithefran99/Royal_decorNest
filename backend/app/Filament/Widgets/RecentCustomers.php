<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use Filament\Widgets\Widget;

class RecentCustomers extends Widget
{
    protected string $view = 'filament.widgets.recent-customers';

    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 4];

    protected function getViewData(): array
    {
        return [
            'customers' => Customer::latest()->limit(6)->get(['id', 'name', 'email', 'phone', 'created_at']),
        ];
    }
}
