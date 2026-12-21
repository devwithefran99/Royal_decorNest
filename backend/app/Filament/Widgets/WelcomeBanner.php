<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use Filament\Widgets\Widget;

class WelcomeBanner extends Widget
{
    protected string $view = 'filament.widgets.welcome-banner';

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 8];

    protected function getViewData(): array
    {
        $hour = now()->hour;

        return [
            'name' => str(auth('admin')->user()?->name)->before(' ')->toString(),
            'greeting' => match (true) {
                $hour < 12 => 'Good morning',
                $hour < 17 => 'Good afternoon',
                default => 'Good evening',
            },
            'newToday' => Customer::whereDate('created_at', today())->count(),
            'websiteUrl' => config('app.frontend_url'),
        ];
    }
}
