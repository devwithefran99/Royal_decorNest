<?php

namespace App\Filament\Pages\Delivery;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

/** Parcels Steadfast is bringing back. An order leaves this list when staff write down what came. */
class FailedParcels extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Delivery';

    protected static ?string $navigationLabel = 'Failed / Returned';

    protected static ?string $title = 'Failed / Returned Parcels';

    protected static ?string $slug = 'failed-parcels';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return (string) (Order::comingBack()->count() ?: '') ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Parcels coming back';
    }

    public function getSubheading(): ?string
    {
        return 'When a parcel is back in the shop, open it and tap “Return / exchange”.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return OrdersTable::configure($table->query(Order::query()->comingBack()))
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('No parcels are coming back');
    }
}
