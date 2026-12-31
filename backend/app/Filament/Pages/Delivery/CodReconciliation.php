<?php

namespace App\Filament\Pages\Delivery;

use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\CourierPayment;
use App\Models\Order;
use App\Services\CourierPayments;
use App\Services\Steadfast;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Did Steadfast pay for every delivered order, and the right amount? */
class CodReconciliation extends Page implements HasTable
{
    use InteractsWithTable;

    public const LATE_AFTER_DAYS = 7;

    /** How long ago it was delivered: name, from and to in full days. */
    private const AGES = [['Less than 3 days', 0, 2], ['3 to 6 days', 3, 6], ['7 to 13 days', 7, 13], ['14 days or more', 14, PHP_INT_MAX]];

    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static ?string $navigationLabel = 'COD Reconciliation';

    protected static ?string $title = 'COD Reconciliation';

    protected static ?string $slug = 'cod-reconciliation';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.cod-reconciliation';

    /** waiting, late, different or payments */
    #[Url]
    public string $show = 'waiting';

    /** The shop's money is not for all staff. */
    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    public function choose(string $show): void
    {
        $this->show = $show;
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        return OrdersTable::configure($table->query(fn (): Builder => $this->orders($this->show)))
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('No orders here');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('read')
                ->label('Read now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => app(Steadfast::class)->hasKeys())
                ->action(function (): void {
                    set_time_limit(120);

                    try {
                        $saved = app(CourierPayments::class)->read();
                    } catch (ShopRuleException $e) {
                        Notification::make()->title($e->getMessage())->danger()->persistent()->send();

                        return;
                    }

                    Notification::make()->title($saved ? "{$saved} ".($saved === 1 ? 'payment' : 'payments').' read' : 'No new payments')->success()->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $read = CourierPayments::setting(CourierPayments::LAST_READ);
        $time = fn (Carbon $time, string $format = 'j M Y'): string => $time->timezone(FilamentTimezone::get())->format($format);
        $waiting = $this->orders('waiting');
        $owed = (clone $waiting)->with('returns')->get()->map(fn (Order $order): array => [
            'days' => (int) $order->delivered_at->diffInDays(now()),
            'money' => $order->toCollect(),
        ]);
        $ages = collect(self::AGES)->map(fn (array $age): array => [
            'label' => $age[0],
            'late' => $age[1] >= self::LATE_AFTER_DAYS,
            'orders' => $owed->whereBetween('days', [$age[1], $age[2]])->count(),
            'money' => $owed->whereBetween('days', [$age[1], $age[2]])->sum('money'),
        ]);
        $payments = CourierPayment::withCount('orders')->withSum('orders', 'courier_paid')->latest('made_at')->limit(30)->get();

        return [
            'time' => $time,
            'read' => $read ? $time(Carbon::parse($read), 'j M, g:i A') : null,
            'chips' => [
                'waiting' => ['Waiting for money', (clone $waiting)->count()],
                'late' => [self::LATE_AFTER_DAYS.' days or more', $this->orders('late')->count()],
                'different' => ['Amount is different', $this->orders('different')->count()],
                'payments' => ['Payments', null],
            ],
            'waitingMoney' => $owed->sum('money'),
            'ages' => $ages,
            'lateMoney' => $owed->where('days', '>=', self::LATE_AFTER_DAYS)->sum('money'),
            'lastPayment' => $payments->whereNotNull('paid_at')->first(),
            'graph' => $payments->whereNotNull('paid_at')->take(12)->reverse()->values(),
            'payments' => $payments,
        ];
    }

    /** @return Builder<Order> */
    private function orders(string $show): Builder
    {
        return match ($show) {
            'late' => Order::waitingForMoney()->where('delivered_at', '<=', now()->subDays(self::LATE_AFTER_DAYS)),
            'different' => Order::paidDifferently(),
            default => Order::waitingForMoney(),
        };
    }
}
