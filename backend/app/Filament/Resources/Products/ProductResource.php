<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

use function Filament\Support\original_request;

/** Deleted products are only hidden (ProductActions), so old orders and stock history stay complete. */
class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    /** No group: used every day, so it sits at the top of the sidebar, one tap away. */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    /** "Products", with "Add product" inside it: shown once Products is open. Only one of them is marked as open. */
    public static function getNavigationItems(): array
    {
        $create = static::getRouteBaseName().'.create';

        return [
            ...array_map(
                fn (NavigationItem $item) => $item->isActiveWhen(fn (): bool => original_request()->routeIs(static::getNavigationItemActiveRoutePattern())
                    && ! original_request()->routeIs($create)),
                parent::getNavigationItems(),
            ),
            NavigationItem::make('Add product')
                ->key(static::class.'.create')
                ->parentItem(static::getNavigationLabel())
                ->visible(fn (): bool => static::canCreate())
                ->isActiveWhen(fn (): bool => original_request()->routeIs($create))
                ->url(fn (): string => static::getUrl('create')),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'code'];
    }

    /** Reports link to deleted products too. */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withTrashed();
    }

    public static function canDelete(Model $record): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
