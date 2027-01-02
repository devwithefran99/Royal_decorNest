<?php

namespace App\Filament\Resources\Stock;

use App\Filament\Resources\Stock\Pages\ListStock;
use App\Filament\Resources\Stock\Pages\ViewStock;
use App\Filament\Resources\Stock\RelationManagers\MovementsRelationManager;
use App\Filament\Resources\Stock\Tables\StockTable;
use App\Models\ProductVariant;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** How many we have of each colour/size. The number changes only through the stock actions and orders. */
class StockResource extends Resource
{
    protected static ?string $model = ProductVariant::class;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?string $navigationLabel = 'Stock';

    protected static ?string $modelLabel = 'stock';

    protected static ?string $pluralModelLabel = 'Stock';

    protected static ?string $slug = 'stock';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()
                ->columns(['default' => 2, 'md' => 4])
                ->schema([
                    TextEntry::make('stock')
                        ->label('In stock now')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->color(fn (ProductVariant $record): string => self::color($record)),
                    TextEntry::make('low_stock_at')->label('Warn at'),
                    TextEntry::make('kind')->label('Design / colour / size')->state(fn (ProductVariant $record): string => $record->label()),
                    TextEntry::make('product.code')->label('Code'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return StockTable::configure($table);
    }

    public static function color(ProductVariant $variant): string
    {
        return match (true) {
            $variant->stock === 0 => 'danger',
            $variant->stock <= $variant->low_stock_at => 'warning',
            default => 'success',
        };
    }

    public static function getRelations(): array
    {
        return [MovementsRelationManager::class];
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
            'index' => ListStock::route('/'),
            'view' => ViewStock::route('/{record}'),
        ];
    }
}
