<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Pages\Reports\SalesReport;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Stock\StockResource;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Today's sales and what needs attention. "Today" is the day in Dhaka. */
class ShopStats extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|array|null $columns = ['default' => 2, 'lg' => 4];

    protected function getStats(): array
    {
        $today = Order::where('created_at', '>=', now('Asia/Dhaka')->startOfDay()->utc());
        $soldToday = (clone $today)->whereIn('status', OrderStatus::sold());
        $returnedToday = OrderReturn::whereIn('order_id', (clone $soldToday)->select('id'))->sum('goods_value');
        $low = ProductVariant::ofActiveProducts()->lowStock()->count();
        $out = ProductVariant::ofActiveProducts()->outOfStock()->count();
        $pending = Order::where('status', OrderStatus::Pending)->count();

        return [
            Stat::make('Orders today', (clone $today)->count())
                ->url(OrderResource::getUrl()),
            Stat::make('Sold today', '৳'.number_format($soldToday->sum('total') - $returnedToday))
                ->url(SalesReport::getUrl(['period' => 'today'])),
            Stat::make('Pending orders', $pending)
                ->color($pending ? 'warning' : 'gray')
                ->url(OrderResource::getUrl('index', ['tab' => 'pending'])),
            Stat::make('Low stock', $low + $out)
                ->description("{$out} finished")
                ->color($out ? 'danger' : 'gray')
                ->url(StockResource::getUrl('index', ['tab' => $low ? 'low' : 'out'])),
        ];
    }
}
