<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Resources\ProductOptions\ProductOptionResource;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Subcategory;
use App\Support\VariantLines;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ProductForm
{
    private const MAX_DESIGNS = 30;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()
                ->columns(['default' => 2])
                ->schema([
                    self::photos('photos')
                        ->label('Photos')
                        ->helperText('The first one is the main photo. Drag to change the order.')
                        ->placeholder('+ Add photos')
                        ->multiple()
                        ->panelLayout('grid')
                        ->maxFiles(6)
                        ->reorderable()
                        ->appendFiles()
                        ->visible(fn (Get $get): bool => ! $get('has_choices')),
                    // The other photos on the website are those of the designs and colours
                    self::photos('main_photo')
                        ->label('Main photo')
                        ->helperText('Empty = the first design\'s photo. The other photos come from the designs and colours.')
                        ->placeholder('+ Add photo')
                        ->visible(fn (Get $get): bool => (bool) $get('has_choices')),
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
                    TextInput::make('price')
                        ->label('Sell price')
                        ->numeric()->integer()->minValue(1)->maxValue(10000000)
                        ->prefix('৳')
                        ->required()
                        ->live(onBlur: true),
                    TextInput::make('buy_price')
                        ->label('Buy price')
                        ->helperText('Only you can see it.')
                        ->numeric()->integer()->minValue(0)->maxValue(10000000)
                        ->prefix('৳')
                        ->placeholder('Optional')
                        ->live(onBlur: true)
                        ->visible(self::seesBuyPrice(...)),
                    TextEntry::make('profit')
                        ->label('Your profit on each')
                        ->state(fn (Get $get): string => self::taka(self::profit($get)))
                        ->color(fn (Get $get): string => self::profit($get) < 0 ? 'danger' : 'success')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold)
                        ->visible(fn (Get $get): bool => self::seesBuyPrice() && filled($get('buy_price')) && filled($get('price'))),
                    TextInput::make('pieces')
                        ->label('How many pieces do you have?')
                        ->placeholder('0')
                        ->numeric()->integer()->minValue(0)->maxValue(100000)
                        ->visible(fn (CreateProduct|EditProduct $livewire, ?Product $record): bool => $record === null && ! self::hasKinds($livewire))
                        ->columnSpanFull(),
                    TextEntry::make('in_stock')
                        ->label('Pieces in stock')
                        ->state(fn (Product $record): int => (int) $record->variants->sum('stock'))
                        ->helperText('Change it in Inventory → Stock.')
                        ->visible(fn (CreateProduct|EditProduct $livewire, ?Product $record): bool => $record !== null && ! self::hasKinds($livewire))
                        ->columnSpanFull(),
                    Toggle::make('has_choices')
                        ->label('Customers choose a design, colour or size')
                        ->live()
                        ->afterStateUpdated(function (CreateProduct|EditProduct $livewire, bool $state): void {
                            // The main photo goes along to the other photo field
                            if ($state) {
                                $livewire->data['main_photo'] = array_slice($livewire->data['photos'] ?? [], 0, 1, true);

                                return;
                            }
                            self::follow($livewire, [], [], []);

                            if (! $livewire->data['has_choices']) {
                                $livewire->data['photos'] = ($livewire->data['main_photo'] ?? []) + array_slice($livewire->data['photos'] ?? [], 1, null, true);
                            }
                        })
                        ->columnSpanFull(),
                ]),

            Section::make('What can customers choose?')
                ->description('Fill in only what this product has.')
                ->columns(['default' => 1, 'sm' => 2])
                ->visible(fn (Get $get): bool => (bool) $get('has_choices'))
                ->schema([
                    Actions::make([self::addDesigns()])->key('designs')->columnSpanFull(),
                    self::options(ProductOption::COLOR, 'Colours'),
                    self::options(ProductOption::SIZE, 'Sizes'),
                    self::cards(),
                    self::sizePrices(),
                ]),

            Section::make('Discount and website')
                ->columns(['default' => 2])
                ->schema([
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
                            $prices = collect($get('size_prices'))->pluck('price')->push($get('price'))->filter(filled(...));

                            if ($get('discount_type') === Product::AMOUNT && $prices->isNotEmpty() && (int) $value >= (int) $prices->min()) {
                                $fail('The discount must be less than the sell price of every size.');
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
                        ->weight(FontWeight::Bold)
                        ->visible(self::hasDiscount(...)),
                    Toggle::make('is_active')
                        ->label('For sale')
                        ->helperText('Off = customers do not see it on the website.')
                        ->default(true)
                        ->columnSpanFull(),
                    ToggleButtons::make('home_section')
                        ->label('Show on home page')
                        ->helperText('With None it is only on the shop page.')
                        ->options(['none' => 'None', Product::BEST_SELLER => 'Best sellers', Product::NEW_ARRIVAL => 'New arrivals'])
                        ->default('none')
                        ->formatStateUsing(fn (?string $state): string => $state ?: 'none')
                        ->dehydrateStateUsing(fn (?string $state): ?string => $state === 'none' ? null : $state)
                        ->inline()
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('More options')
                ->description('Description, low stock warning')
                ->columns(['default' => 2])
                ->collapsed()
                ->schema([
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
                    TextInput::make('low_stock_at')
                        ->label('Warn me when this many are left')
                        ->placeholder('Not the same for all')
                        ->numeric()->integer()->minValue(0)->maxValue(100000)
                        ->default(2)
                        ->columnSpanFull()
                        ->required(fn (?Product $record): bool => $record === null),
                ]),
        ]);
    }

    /** Several can be chosen, from Catalog → Attributes; the "+" adds a missing one to that list. */
    private static function options(string $type, string $label): Select
    {
        $one = $type === ProductOption::COLOR ? 'colour' : 'size';

        return Select::make("{$type}s")
            ->label($label)
            ->placeholder("Choose, or + for a new {$one}")
            ->multiple()
            ->options(fn (?Product $record): array => self::known($type, $record))
            ->searchable()
            ->createOptionForm([ProductOptionResource::nameInput($type)])
            ->createOptionUsing(fn (array $data): string => ProductOption::create(['type' => $type, 'name' => $data['name']])->name)
            ->createOptionAction(fn (Action $action): Action => $action->modalHeading("Add {$one}"))
            ->live()
            ->afterStateUpdated(fn (CreateProduct|EditProduct $livewire) => self::follow($livewire))
            ->dehydrated(false);
    }

    /** All photos in one go: each becomes a design with its own card. */
    private static function addDesigns(): Action
    {
        return Action::make('addDesigns')
            ->label('Add design photos')
            ->icon(Heroicon::OutlinedPhoto)
            ->outlined()
            ->modalHeading('Add design photos')
            ->modalDescription('Choose all photos together. Each photo becomes one design.')
            ->modalSubmitActionLabel('Add')
            ->schema([
                self::photos('files')
                    ->hiddenLabel()
                    ->validationAttribute('photos')
                    ->placeholder('+ Choose photos')
                    ->multiple()
                    ->panelLayout('grid')
                    ->maxFiles(self::MAX_DESIGNS)
                    ->storeFiles(false) // below, in the order of their names
                    ->required(),
            ])
            ->action(function (array $data, CreateProduct|EditProduct $livewire): void {
                $cards = self::read($livewire);
                $files = collect($data['files'])
                    ->sortBy(fn (TemporaryUploadedFile $file): string => $file->getClientOriginalName(), SORT_NATURAL | SORT_FLAG_CASE)
                    ->take(max(0, self::MAX_DESIGNS - count(VariantLines::values($cards, 'design'))))
                    // Stored now, because a card only shows a stored photo
                    ->map(fn (TemporaryUploadedFile $file): string => $file->store('products', 'public'))
                    ->values()->all();
                $names = VariantLines::newDesigns($cards, count($files));
                $cards = VariantLines::sync($cards, [...VariantLines::values($cards, 'design'), ...$names], VariantLines::values($cards, 'color'), VariantLines::sizes($cards));

                foreach ($cards as $key => $card) {
                    if (($at = array_search($card['design'], $names, true)) !== false && empty($card['photo'])) {
                        $cards[$key]['photo'] = [(string) Str::uuid() => $files[$at]];
                    }
                }
                self::write($livewire, $cards);
            });
    }

    /** One card for each design and colour: its photo, and how many there are of each size. */
    private static function cards(): Repeater
    {
        return Repeater::make('cards')
            ->hiddenLabel()
            ->validationAttribute('choices')
            ->helperText(fn (CreateProduct|EditProduct $livewire, ?Product $record): ?string => implode(' ', array_filter([
                count(VariantLines::sizes(self::read($livewire))) > 1 ? 'Leave a size empty when it does not come in that size.' : null,
                $record ? 'Pieces already in stock change from Inventory → Stock.' : null,
            ])) ?: null)
            ->itemLabel(fn (array $state): string => VariantLines::label($state) ?: 'How many do you have?')
            ->grid(['default' => 1, 'lg' => 2])
            ->extraAttributes(['class' => 'rd-kinds rd-cards'])
            ->columnSpanFull()
            ->schema([
                Hidden::make('design'),
                Hidden::make('color'),
                self::photos('photo')
                    ->hiddenLabel()
                    ->placeholder('+ Photo')
                    ->visible(fn (Get $get): bool => filled($get('design')) || filled($get('color'))),
                Repeater::make('sizes')
                    ->hiddenLabel()
                    ->schema([
                        Hidden::make('id'),
                        Hidden::make('size'),
                        TextInput::make('pieces')
                            ->hiddenLabel()
                            ->prefix(fn (Get $get): ?string => $get('size') ?: null)
                            ->suffix('pieces')
                            ->numeric()->integer()->minValue(0)->maxValue(100000)
                            ->visible(fn (Get $get): bool => blank($get('id'))),
                        TextInput::make('stock')
                            ->hiddenLabel()
                            ->prefix(fn (Get $get): ?string => $get('size') ?: null)
                            ->suffix('in stock')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (Get $get): bool => filled($get('id'))),
                    ])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false),
            ])
            ->defaultItems(0)
            ->addable(false)
            ->reorderable(false)
            // Saved ones have stock history, so only new ones can be removed
            ->deleteAction(fn (Action $action): Action => $action
                ->hidden(function (array $arguments, CreateProduct|EditProduct $livewire): bool {
                    $cards = $livewire->data['cards'] ?? [];

                    return count($cards) < 2 || VariantLines::isSaved($cards[$arguments['item'] ?? ''] ?? []);
                }))
            ->afterStateUpdated(fn (CreateProduct|EditProduct $livewire) => self::write($livewire, $livewire->data['cards'] ?? []))
            ->extraItemActions([self::rename()])
            ->visible(fn (CreateProduct|EditProduct $livewire): bool => self::hasKinds($livewire))
            ->rule(fn (?Product $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $kinds = [];

                foreach ($value as $card) {
                    foreach ($card['sizes'] ?? [] as $row) {
                        $kinds[] = mb_strtolower(implode('|', [$card['design'] ?? '', $card['color'] ?? '', $row['size'] ?? '']));
                    }
                    if (! VariantLines::isSaved($card) && array_filter($card['sizes'] ?? [], fn (array $row): bool => filled($row['pieces'] ?? null) || blank($row['size'] ?? null)) === []) {
                        $fail((VariantLines::label($card) ?: 'Sizes').': write how many you have, or 0 when it is finished.');
                    }
                }
                if (count($kinds) !== count(array_unique($kinds))) {
                    $fail('Two have the same design, colour and size.');
                }
                foreach ([ProductOption::COLOR => VariantLines::values($value, 'color'), ProductOption::SIZE => VariantLines::sizes($value)] as $type => $used) {
                    if ($unknown = array_diff($used, self::known($type, $record))) {
                        $fail(reset($unknown).' cannot be chosen. See Catalog → Attributes.');
                    }
                }
            });
    }

    /** To give a design its own name, or to put a wrong colour or size right. */
    private static function rename(): Action
    {
        $choose = fn (string $path, string $type, string $label): Select => Select::make($path)
            ->label($label)
            ->placeholder('None')
            ->searchable()
            ->options(fn (?Product $record): array => self::known($type, $record));
        $card = fn (array $arguments, CreateProduct|EditProduct $livewire): array => $livewire->data['cards'][$arguments['item'] ?? ''] ?? [];
        $savedRows = fn (array $card): array => array_filter($card['sizes'] ?? [], fn (array $row): bool => filled($row['id'] ?? null));

        return Action::make('rename')
            ->label('Change name')
            ->icon(Heroicon::PencilSquare)
            ->color('gray')
            ->visible(fn (array $arguments, CreateProduct|EditProduct $livewire): bool => filled($card($arguments, $livewire)['design'] ?? null) || VariantLines::isSaved($card($arguments, $livewire)))
            ->modalHeading('Change name')
            ->modalDescription('Only this one changes. Its photo and stock stay.')
            ->modalSubmitActionLabel('Change')
            ->fillForm(fn (array $arguments, CreateProduct|EditProduct $livewire): array => [
                ...Arr::only($card($arguments, $livewire), ['design', 'color']),
                'sizes' => array_map(fn (array $row): string => $row['size'], $savedRows($card($arguments, $livewire))),
            ])
            ->schema(fn (array $arguments, CreateProduct|EditProduct $livewire): array => [
                TextInput::make('design')
                    ->label('Design name')
                    ->helperText('Customers see it, for example "Flower".')
                    ->maxLength(50)
                    ->regex('/^[^|~]*$/')
                    ->trim(),
                $choose('color', ProductOption::COLOR, 'Colour'),
                // Only to correct a saved one; new ones follow the sizes chosen above
                ...collect($savedRows($card($arguments, $livewire)))
                    ->map(fn (array $row, string $key): Select => $choose("sizes.{$key}", ProductOption::SIZE, $row['size'] === '' ? 'Size' : "Size ({$row['size']})"))
                    ->values()->all(),
            ])
            ->action(function (array $arguments, array $data, CreateProduct|EditProduct $livewire) use ($savedRows): void {
                $cards = $livewire->data['cards'] ?? [];
                $item = $arguments['item'];

                if (! isset($cards[$item])) {
                    return;
                }

                // Only this card, also when another one has the same design name
                $cards[$item]['design'] = trim((string) ($data['design'] ?? ''));
                $cards[$item]['color'] = (string) ($data['color'] ?? '');

                $renamed = [];
                foreach ($savedRows($cards[$item]) as $key => $row) {
                    $cards[$item]['sizes'][$key]['size'] = $size = (string) ($data['sizes'][$key] ?? '');
                    $renamed[$size] = $row['size'];
                }
                self::write($livewire, $cards, $renamed);
            });
    }

    /** Only with two sizes or more: one size costs what the product costs. */
    private static function sizePrices(): Repeater
    {
        return Repeater::make('size_prices')
            ->label('Price of each size')
            ->helperText('Leave empty when a size costs the same as the price above. The discount is for every size.')
            ->itemLabel(fn (array $state): string => (string) ($state['size'] ?? ''))
            ->grid(['default' => 1, 'sm' => 2])
            ->extraAttributes(['class' => 'rd-kinds rd-size-prices'])
            ->columnSpanFull()
            ->columns(['default' => 2])
            ->schema([
                Hidden::make('size'),
                TextInput::make('price')
                    ->label('Sell price')
                    ->numeric()->integer()->minValue(1)->maxValue(10000000)
                    ->prefix('৳')
                    ->placeholder(fn (CreateProduct|EditProduct $livewire): ?string => $livewire->data['price'] ?? null)
                    ->live(onBlur: true),
                TextInput::make('buy_price')
                    ->label('Buy price')
                    ->numeric()->integer()->minValue(0)->maxValue(10000000)
                    ->prefix('৳')
                    ->placeholder(fn (CreateProduct|EditProduct $livewire): ?string => $livewire->data['buy_price'] ?? null)
                    ->visible(self::seesBuyPrice(...)),
            ])
            ->defaultItems(0)
            ->addable(false)
            ->deletable(false)
            ->reorderable(false)
            ->visible(fn (CreateProduct|EditProduct $livewire): bool => count($livewire->data['size_prices'] ?? []) > 1);
    }

    /** After choosing colours or sizes: the cards follow. Without lists, everything chosen is taken away. */
    private static function follow(CreateProduct|EditProduct $livewire, ?array $designs = null, ?array $colors = null, ?array $sizes = null): void
    {
        $cards = self::read($livewire);
        $designs ??= VariantLines::values($cards, 'design');
        $colors ??= array_values($livewire->data['colors'] ?? []);
        $sizes ??= array_values($livewire->data['sizes'] ?? []);
        self::write($livewire, $cards = VariantLines::sync($cards, $designs, $colors, $sizes));

        $kept = [
            ...array_diff(VariantLines::values($cards, 'design'), $designs),
            ...array_diff(VariantLines::values($cards, 'color'), $colors),
            ...array_diff(VariantLines::sizes($cards), $sizes),
        ];

        if ($kept !== []) {
            Notification::make()
                ->title(implode(', ', $kept).(count($kept) > 1 ? ' stay' : ' stays'))
                ->body('It has stock history. To stop selling it, set its stock to 0 in Inventory → Stock.')
                ->warning()
                ->send();
        }
    }

    /** The cards on the form. While there is nothing to choose, the one card has the pieces typed above. */
    private static function read(CreateProduct|EditProduct $livewire): array
    {
        $cards = $livewire->data['cards'] ?? [];

        return $cards === []
            ? VariantLines::keyed([VariantLines::card(sizes: [VariantLines::row(pieces: $livewire->data['pieces'] ?? null)])])
            : $cards;
    }

    /**
     * Shows these cards, with the same colours and sizes chosen above and a price for each size.
     *
     * @param  array<string, string>  $renamed  a size's old name by its new one, so its price goes along
     */
    private static function write(CreateProduct|EditProduct $livewire, array $cards, array $renamed = []): void
    {
        $sizes = VariantLines::sizes($cards);
        $prices = collect($livewire->data['size_prices'] ?? [])->keyBy('size');
        $hasKinds = VariantLines::hasKinds($cards);
        $isSaved = array_filter($cards, VariantLines::isSaved(...)) !== [];

        if (! $hasKinds && ! $isSaved) {
            $livewire->data['pieces'] = collect($cards)->pluck('sizes')->flatten(1)->first()['pieces'] ?? null;
        }

        $livewire->data['cards'] = $hasKinds || $isSaved ? $cards : [];
        $livewire->data['colors'] = VariantLines::values($cards, 'color');
        $livewire->data['sizes'] = $sizes;
        $livewire->data['has_choices'] = $hasKinds || ($livewire->data['has_choices'] ?? false);
        $livewire->data['size_prices'] = collect($sizes)->mapWithKeys(fn (string $size): array => ['size-'.md5($size) => [
            'price' => null,
            ...($prices[$size] ?? $prices[$renamed[$size] ?? ''] ?? []),
            'size' => $size,
        ]])->all();
    }

    private static function hasKinds(CreateProduct|EditProduct $livewire): bool
    {
        return VariantLines::hasKinds($livewire->data['cards'] ?? []);
    }

    /** The colours or sizes to choose from, with those this product already has. */
    private static function known(string $type, ?Product $record): array
    {
        return ProductOption::options($type, $record ? $record->variants->pluck($type)->all() : []);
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
