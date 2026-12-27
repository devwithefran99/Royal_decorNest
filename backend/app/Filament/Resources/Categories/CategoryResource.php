<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Models\Subcategory;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** The website's categories and the types inside them. One with products can be hidden, not deleted. */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $slug = 'categories';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')
                ->placeholder('e.g. Wall Clocks')
                ->required()
                ->maxLength(50)
                ->unique(ignoreRecord: true),
            TextInput::make('tagline')
                ->label('Short line')
                ->helperText('Shown under the name on the website.')
                ->placeholder('Optional')
                ->maxLength(100),
            Select::make('icon')
                ->helperText('The small picture on the home page.')
                ->options(Category::ICONS)
                ->default('sparkles')
                ->selectablePlaceholder(false)
                ->required(),
            Toggle::make('is_active')
                ->label('Show on website')
                ->helperText('Off: the category leaves the menus. Its products are still for sale under Shop All.')
                ->default(true),
            Repeater::make('subcategories')
                ->label('Types')
                ->helperText('Drag to change the order. A type that has products cannot be removed.')
                ->relationship()
                ->orderColumn('sort')
                ->simple(
                    TextInput::make('name')
                        ->placeholder('e.g. Wooden Clock')
                        ->required()
                        ->maxLength(50)
                        ->distinct(),
                )
                ->defaultItems(0)
                ->addActionLabel('Add a type')
                ->deleteAction(fn (Action $action): Action => $action
                    ->hidden(fn (array $arguments): bool => self::typeIsUsed((string) ($arguments['item'] ?? '')))),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('subcategories')->withCount('products'))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Done' : 'Change order'))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')->weight(FontWeight::SemiBold),
                        TextColumn::make('types')
                            ->state(fn (Category $record): string => $record->subcategories->pluck('name')->join(', ') ?: 'No types')
                            ->color('gray')
                            ->wrap(),
                    ]),
                    Stack::make([
                        TextColumn::make('products_count')
                            ->formatStateUsing(fn (int $state): string => $state === 1 ? '1 product' : "{$state} products")
                            ->color('gray'),
                        TextColumn::make('is_active')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Shown' : 'Hidden')
                            ->badge()
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    ])->alignment(Alignment::End)->space(1)->grow(false),
                ])->from('xs'),
            ])
            ->recordActions([
                // Delete is inside the form: row buttons are hidden on phones
                EditAction::make()->extraModalFooterActions([
                    DeleteAction::make()
                        ->visible(fn (Category $record): bool => self::canDelete($record))
                        ->cancelParentActions(),
                ]),
            ])
            ->recordAction('edit')
            ->paginated(false);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Category && ! $record->products()->exists();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }

    /** Saved lines have the key "record-<id>"; new ones have a random key. */
    private static function typeIsUsed(string $item): bool
    {
        return str_starts_with($item, 'record-')
            && (bool) Subcategory::with('category')->find((int) substr($item, 7))?->isUsed();
    }
}
