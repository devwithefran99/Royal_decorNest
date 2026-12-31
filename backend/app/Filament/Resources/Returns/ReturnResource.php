<?php

namespace App\Filament\Resources\Returns;

use App\Filament\Resources\Returns\Pages\ListReturns;
use App\Filament\Resources\Returns\Pages\ViewReturn;
use App\Filament\Resources\Returns\Tables\ReturnsTable;
use App\Models\OrderReturn;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** What customers gave back to the rider, and the exchanges still to send. Returns are added on the order's page. */
class ReturnResource extends Resource
{
    protected static ?string $model = OrderReturn::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Returns & Exchanges';

    protected static ?string $modelLabel = 'return';

    protected static ?string $pluralModelLabel = 'returns & exchanges';

    protected static ?string $slug = 'returns';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([View::make('filament.returns.details')]);
    }

    public static function table(Table $table): Table
    {
        return ReturnsTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (OrderReturn::waiting()->count() ?: '') ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Exchanges to send';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReturns::route('/'),
            'view' => ViewReturn::route('/{record}'),
        ];
    }
}
