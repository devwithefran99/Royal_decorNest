<?php

namespace App\Filament\Pages\Settings;

use App\Exceptions\ShopRuleException;
use App\Models\Order;
use App\Models\Setting;
use App\Services\CourierPayments;
use App\Services\CourierService;
use App\Services\Steadfast;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use UnitEnum;

/** Is Steadfast connected and answering? The keys are only in .env and are never shown here. */
class CourierSettings extends Page
{
    protected string $view = 'filament.pages.courier-settings';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Courier';

    protected static ?string $title = 'Courier Settings';

    protected static ?string $slug = 'settings/courier';

    protected static ?int $navigationSort = 4;

    /** The account's balance is not for all staff. */
    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')
                ->label('Test connection')
                ->icon(Heroicon::OutlinedSignal)
                ->visible(fn (): bool => app(Steadfast::class)->hasKeys())
                ->action(function (): void {
                    try {
                        $balance = app(CourierPayments::class)->readBalance();
                    } catch (ShopRuleException $e) {
                        Notification::make()->title($e->getMessage())->danger()->persistent()->send();

                        return;
                    }

                    Notification::make()->title('Steadfast is connected')->body('Balance: ৳'.number_format($balance))->success()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $checked = Setting::where('key', CourierService::LAST_CHECK)->value('value');
        $checked = $checked ? Carbon::parse($checked) : null;
        $hasKeys = app(Steadfast::class)->hasKeys();

        return [
            'hasKeys' => $hasKeys,
            'canSend' => app(CourierService::class)->canSend(),
            'open' => Order::withCourier()->whereIn('status', ['confirmed', 'shipped'])->count(),
            'checked' => $checked?->timezone(FilamentTimezone::get())->format('j M, g:i A'),
            'late' => $hasKeys && (! $checked || $checked->lt(now()->subHours(3))),
        ];
    }
}
