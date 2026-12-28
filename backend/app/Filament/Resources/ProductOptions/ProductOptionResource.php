<?php

namespace App\Filament\Resources\ProductOptions;

use App\Filament\Resources\ProductOptions\Pages\ManageProductOptions;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

/** The colours and sizes a product can have. One that products use can be switched off, not deleted. */
class ProductOptionResource extends Resource
{
    protected static ?string $model = ProductOption::class;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $modelLabel = 'attribute';

    protected static ?string $slug = 'attributes';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            self::nameInput(fn (?Model $record, ManageProductOptions $livewire): string => $record instanceof ProductOption ? $record->type : $livewire->type())
                ->helperText(fn (?Model $record): ?string => $record instanceof ProductOption
                    ? 'A new name also changes on the website and on every product that has it. Old orders keep the old name.'
                    : null),
            Toggle::make('is_active')
                ->label('Can be chosen')
                ->helperText('Off: it cannot be chosen for new products. Products that have it keep it.')
                ->default(true),
        ]);
    }

    /** Also used by the "+" on the product form. */
    public static function nameInput(string|Closure $type): TextInput
    {
        return TextInput::make('name')
            ->required()
            ->maxLength(50)
            ->rule(fn (TextInput $component, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component, $record, $type): void {
                $same = ProductOption::named((string) $component->evaluate($type), (string) $value)
                    ->when($record instanceof ProductOption, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
                    ->first();

                if ($same) {
                    $fail($same->is_active ? "{$same->name} is already in the list." : "{$same->name} is already in the list, but switched off.");
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->addSelect(['products_count' => ProductVariant::query()
                ->selectRaw('COUNT(DISTINCT product_variants.product_id)')
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $c) => $c->where('product_options.type', ProductOption::COLOR)->whereColumn('product_variants.color', 'product_options.name'))
                    ->orWhere(fn (Builder $s) => $s->where('product_options.type', ProductOption::SIZE)->whereColumn('product_variants.size', 'product_options.name'))),
            ]))
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Done' : 'Change order'))
            ->columns([
                Split::make([
                    TextColumn::make('name')->weight(FontWeight::SemiBold)->wrap(),
                    Stack::make([
                        TextColumn::make('products_count')
                            ->formatStateUsing(fn (int $state): string => $state === 1 ? '1 product' : "{$state} products")
                            ->color('gray'),
                        TextColumn::make('is_active')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off')
                            ->badge()
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    ])->alignment(Alignment::End)->space(1)->grow(false),
                ])->from('xs'),
            ])
            ->recordActions([
                // Delete is inside the form: row buttons are hidden on phones
                EditAction::make()
                    ->modalHeading(fn (ProductOption $record): string => "Edit {$record->name}")
                    ->extraModalFooterActions([
                        DeleteAction::make()
                            ->modalHeading(fn (ProductOption $record): string => "Delete {$record->name}")
                            ->visible(fn (ProductOption $record): bool => self::canDelete($record))
                            ->cancelParentActions(),
                    ]),
            ])
            ->recordAction('edit')
            ->emptyStateHeading('Nothing here yet')
            ->paginated(false);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof ProductOption && ! $record->isUsed();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductOptions::route('/')];
    }
}
