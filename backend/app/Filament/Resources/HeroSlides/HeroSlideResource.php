<?php

namespace App\Filament\Resources\HeroSlides;

use App\Filament\Resources\HeroSlides\Pages\ManageHeroSlides;
use App\Models\Category;
use App\Models\HeroSlide;
use App\Models\Product;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** The slides at the top of the home page. With none shown, the website uses its own built-in ones. */
class HeroSlideResource extends Resource
{
    private const MAX_LINES = 4;

    private const MAX_LINE_LENGTH = 18;

    protected static ?string $model = HeroSlide::class;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Banners';

    protected static ?string $modelLabel = 'slide';

    protected static ?string $pluralModelLabel = 'Banners';

    protected static ?string $slug = 'banners';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            FileUpload::make('image')
                ->label('Photo')
                ->helperText('Best with no background (transparent PNG or WebP).')
                ->image()
                ->disk('public')
                ->directory('hero')
                ->visibility('public')
                ->maxSize(5120)
                ->automaticallyResizeImagesMode('contain')
                ->automaticallyResizeImagesToWidth('1000')
                ->automaticallyResizeImagesToHeight('1000')
                ->automaticallyUpscaleImagesWhenResizing(false)
                ->required(),
            TextInput::make('name')
                ->helperText('Shown under the photo.')
                ->placeholder('e.g. Ornate Golden Lantern Trio')
                ->required()
                ->maxLength(60),
            TextInput::make('tag')
                ->label('Big word behind the photo')
                ->helperText('One short word looks best, up to about 10 letters.')
                ->placeholder('e.g. Lanterns')
                ->required()
                ->maxLength(20),
            TextInput::make('eyebrow')
                ->label('Small line on top')
                ->placeholder('e.g. New arrival · Lanterns')
                ->maxLength(50),
            Textarea::make('headline')
                ->helperText('Up to 4 short lines. The first line is gold. The website joins them to fit the screen.')
                ->placeholder("Golden\nlantern light\nfor every\ncorner")
                ->rows(4)
                ->required()
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    $lines = HeroSlide::lines($value);

                    if (count($lines) > self::MAX_LINES) {
                        $fail('Use '.self::MAX_LINES.' lines at most.');
                    }
                    if (collect($lines)->contains(fn (string $line): bool => mb_strlen($line) > self::MAX_LINE_LENGTH)) {
                        $fail('Each line can have '.self::MAX_LINE_LENGTH.' letters at most.');
                    }
                }),
            Textarea::make('text')
                ->helperText('Not shown on phones.')
                ->placeholder('Optional')
                ->rows(3)
                ->maxLength(200),
            ToggleButtons::make('link_type')
                ->label('Button opens')
                ->options([HeroSlide::SHOP => 'Shop All', HeroSlide::CATEGORY => 'Category', HeroSlide::PRODUCT => 'Product'])
                ->default(HeroSlide::SHOP)
                ->inline()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('link_slug', null))
                ->required(),
            Select::make('link_slug')
                ->label(fn (Get $get): string => $get('link_type') === HeroSlide::PRODUCT ? 'Which product' : 'Which category')
                ->helperText('If it leaves the website, the button opens Shop All.')
                ->options(fn (Get $get): array => $get('link_type') === HeroSlide::PRODUCT ? self::products() : Category::options())
                ->searchable()
                ->required()
                ->visible(fn (Get $get): bool => in_array($get('link_type'), [HeroSlide::CATEGORY, HeroSlide::PRODUCT], true)),
            Toggle::make('is_active')
                ->label('Show on website')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Done' : 'Change order'))
            ->columns([
                Split::make([
                    ImageColumn::make('image')->disk('public')->visibility('public')->imageSize(56)->square()->grow(false),
                    Stack::make([
                        TextColumn::make('name')->weight(FontWeight::SemiBold)->wrap(),
                        TextColumn::make('is_active')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Shown' : 'Hidden')
                            ->badge()
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                    ])->space(1),
                ])->from('xs'),
            ])
            ->recordActions([
                // Delete is inside the form: row buttons are hidden on phones
                EditAction::make()->extraModalFooterActions([
                    DeleteAction::make()->cancelParentActions(),
                ]),
            ])
            ->recordAction('edit')
            ->paginated(false);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageHeroSlides::route('/')];
    }

    /** @return array<string, string> */
    private static function products(): array
    {
        return Product::whereNotNull('slug')->latest('id')->get(['slug', 'name', 'is_active'])
            ->mapWithKeys(fn (Product $product): array => [$product->slug => $product->name.($product->is_active ? '' : ' (not for sale)')])
            ->all();
    }
}
