<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Resources\ProductOptions\ProductOptionResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Subcategory;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Product')
                ->columns(['default' => 2])
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),
                    Select::make('category')
                        ->options(fn (): array => Category::options())
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('subcategory', null))
                        ->columnSpanFull(),
                    Select::make('subcategory')
                        ->label('Type')
                        ->options(fn (Get $get): array => Subcategory::options($get('category')))
                        ->visible(fn (Get $get): bool => filled($get('category')))
                        ->columnSpanFull(),
                    self::photos('image')
                        ->label('Main photo'),
                    self::photos('gallery')
                        ->label('More photos')
                        ->helperText('Up to 5. Drag to change the order.')
                        ->multiple()
                        ->maxFiles(5)
                        ->reorderable()
                        ->appendFiles(),
                    Textarea::make('short_description')
                        ->helperText('One or two lines. Shown beside the photos, under the price.')
                        ->rows(3)
                        ->maxLength(300)
                        ->columnSpanFull(),
                    Textarea::make('description')
                        ->label('Full description')
                        ->helperText('All the details: size, material, how to use it. Shown lower on the page, in the Description tab.')
                        ->rows(8)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('For sale')
                        ->helperText('Switch off when you stop selling it.')
                        ->default(true)
                        ->columnSpanFull(),
                    ToggleButtons::make('home_section')
                        ->label('Show on home page')
                        ->helperText('A product can be in one place only. New arrivals also get a NEW badge.')
                        ->options(['none' => 'None', Product::BEST_SELLER => 'Best sellers', Product::NEW_ARRIVAL => 'New arrivals'])
                        ->default('none')
                        ->formatStateUsing(fn (?string $state): string => $state ?: 'none')
                        ->dehydrateStateUsing(fn (?string $state): ?string => $state === 'none' ? null : $state)
                        ->inline()
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('Price')
                ->columns(['default' => 2])
                ->schema([
                    TextInput::make('buy_price')
                        ->label('Buy price')
                        ->helperText('What you paid. Only you can see it.')
                        ->numeric()->integer()->minValue(0)->maxValue(10000000)
                        ->prefix('৳')
                        ->placeholder('Optional')
                        ->live(onBlur: true)
                        ->visible(self::seesBuyPrice(...)),
                    TextInput::make('price')
                        ->label('Sell price')
                        ->helperText('Normal price, before any discount.')
                        ->numeric()->integer()->minValue(1)->maxValue(10000000)
                        ->prefix('৳')
                        ->required()
                        ->live(onBlur: true),
                    ToggleButtons::make('discount_type')
                        ->label('Discount')
                        ->options(['none' => 'None', Product::PERCENT => '%', Product::AMOUNT => '৳'])
                        ->default('none')
                        ->formatStateUsing(fn (?string $state): string => $state ?: 'none')
                        ->dehydrateStateUsing(fn (?string $state): ?string => $state === 'none' ? null : $state)
                        ->inline()
                        ->live()
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('discount_value')
                        ->label(fn (Get $get): string => $get('discount_type') === Product::PERCENT ? 'How many % off' : 'How many taka off')
                        ->validationAttribute('discount')
                        ->numeric()->integer()->minValue(1)
                        ->prefix(fn (Get $get): string => $get('discount_type') === Product::PERCENT ? '%' : '৳')
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if ($get('discount_type') === Product::PERCENT && (int) $value > 99) {
                                $fail('The discount can be 99% at most.');
                            }
                            if ($get('discount_type') === Product::AMOUNT && filled($get('price')) && (int) $value >= (int) $get('price')) {
                                $fail('The discount must be less than the sell price.');
                            }
                        })
                        ->required()
                        ->live(onBlur: true)
                        ->visible(self::hasDiscount(...))
                        ->columnSpanFull(),
                    DatePicker::make('discount_starts_on')
                        ->label('Starts')
                        ->helperText('Empty = now')
                        ->live(onBlur: true)
                        ->visible(self::hasDiscount(...)),
                    DatePicker::make('discount_ends_on')
                        ->label('Last day')
                        ->helperText('Empty = until you stop it')
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (filled($value) && filled($get('discount_starts_on')) && Carbon::parse($value)->lt(Carbon::parse($get('discount_starts_on')))) {
                                $fail('The last day cannot be before the start.');
                            }
                        })
                        ->live(onBlur: true)
                        ->visible(self::hasDiscount(...)),
                    TextEntry::make('customer_pays')
                        ->label('Customer pays')
                        ->state(fn (Get $get): string => self::customerPays(self::preview($get)))
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold),
                    TextEntry::make('profit')
                        ->label('Your profit on each')
                        ->state(fn (Get $get): string => self::taka(self::profit($get)))
                        ->color(fn (Get $get): string => self::profit($get) < 0 ? 'danger' : 'success')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->visible(fn (Get $get): bool => self::seesBuyPrice() && filled($get('buy_price')) && filled($get('price'))),
                ]),

            Section::make('Colours, sizes and stock')
                ->description('One line for each colour and size. Leave both empty if there is only one kind.')
                ->schema([
                    Repeater::make('variants')
                        ->hiddenLabel()
                        ->relationship()
                        ->columns(['default' => 2])
                        ->schema([
                            self::option(ProductOption::COLOR, 'Colour'),
                            self::option(ProductOption::SIZE, 'Size'),
                            TextInput::make('opening_stock')
                                ->label('How many now')
                                ->numeric()->integer()->minValue(0)->maxValue(100000)
                                ->default(0)
                                ->required()
                                ->visible(fn (?Model $record): bool => ! $record?->exists || $record instanceof Product),
                            TextInput::make('stock')
                                ->label('In stock')
                                ->helperText('Change it from Inventory → Stock.')
                                ->disabled()
                                ->dehydrated(false)
                                ->hidden(fn (?Model $record): bool => ! $record?->exists || $record instanceof Product),
                            TextInput::make('low_stock_at')
                                ->label('Warn me at')
                                ->numeric()->integer()->minValue(0)->maxValue(100000)
                                ->default(2)
                                ->required(),
                        ])
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Add another colour or size')
                        ->reorderable(false)
                        // Saved lines have stock history, so only new ones can be removed
                        ->deleteAction(fn (Action $action): Action => $action
                            ->hidden(fn (array $arguments): bool => str_starts_with((string) ($arguments['item'] ?? ''), 'record-')))
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $kinds = collect($value)->map(fn (array $v): string => mb_strtolower(trim($v['color'] ?? '').'|'.trim($v['size'] ?? '')));

                            if ($kinds->duplicates()->isNotEmpty()) {
                                $fail('Two lines have the same colour and size.');
                            }
                        }),
                ]),
        ]);
    }

    /** Chosen from Catalog → Attributes; the "+" adds a missing one to that list. */
    private static function option(string $type, string $label): Select
    {
        return Select::make($type)
            ->label($label)
            ->placeholder('None')
            ->columnSpan(['default' => 2, 'sm' => 1]) // too narrow side by side on phones
            ->options(fn (?Model $record): array => ProductOption::options($type, $record instanceof ProductVariant ? $record->{$type} : null))
            ->searchable()
            ->createOptionForm([ProductOptionResource::nameInput($type)])
            ->createOptionUsing(fn (array $data): string => ProductOption::create(['type' => $type, 'name' => $data['name']])->name)
            ->createOptionAction(fn (Action $action): Action => $action->modalHeading('Add '.mb_strtolower($label)));
    }

    private static function photos(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->disk('public')
            ->directory('products')
            ->visibility('public')
            ->maxSize(5120)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1000')
            ->automaticallyResizeImagesToHeight('1000')
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->columnSpanFull();
    }

    private static function seesBuyPrice(): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    private static function hasDiscount(Get $get): bool
    {
        return in_array($get('discount_type'), [Product::PERCENT, Product::AMOUNT], true);
    }

    /** The product as typed so far, so the form uses the same price rules as orders. */
    private static function preview(Get $get): Product
    {
        $hasDiscount = self::hasDiscount($get);

        return new Product([
            'price' => (int) $get('price'),
            'discount_type' => $hasDiscount ? $get('discount_type') : null,
            'discount_value' => $hasDiscount ? (int) $get('discount_value') : null,
            'discount_starts_on' => $get('discount_starts_on') ?: null,
            'discount_ends_on' => $get('discount_ends_on') ?: null,
        ]);
    }

    private static function customerPays(Product $product): string
    {
        if (! $product->price) {
            return '—';
        }

        $now = self::taka($product->sellingPrice());

        return $product->discount_value && ! $product->hasActiveDiscount()
            ? "{$now} today, ".self::taka($product->discountedPrice()).' during the offer'
            : $now;
    }

    /** With a discount set, the profit during the offer: the number to check before saving. */
    private static function profit(Get $get): int
    {
        return self::preview($get)->discountedPrice() - (int) $get('buy_price');
    }

    private static function taka(int $amount): string
    {
        return ($amount < 0 ? '−' : '').'৳'.number_format(abs($amount));
    }
}
