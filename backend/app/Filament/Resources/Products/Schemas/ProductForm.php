<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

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
                    TextInput::make('price')
                        ->numeric()->integer()->minValue(1)->maxValue(10000000)
                        ->prefix('৳')
                        ->required(),
                    TextInput::make('sale_price')
                        ->label('Sale price')
                        ->numeric()->integer()->minValue(1)
                        ->lt('price')
                        ->prefix('৳')
                        ->placeholder('Optional'),
                    TextInput::make('code')
                        ->placeholder('Made for you')
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Select::make('category')
                        ->options(Product::CATEGORIES),
                    FileUpload::make('image')
                        ->label('Photo')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->maxSize(5120)
                        ->automaticallyResizeImagesMode('contain')
                        ->automaticallyResizeImagesToWidth('1000')
                        ->automaticallyResizeImagesToHeight('1000')
                        ->automaticallyUpscaleImagesWhenResizing(false)
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('For sale')
                        ->helperText('Switch off when you stop selling it.')
                        ->default(true)
                        ->columnSpanFull(),
                ]),

            Section::make('Colours, sizes and stock')
                ->description('One line for each colour and size. Leave both empty if there is only one kind.')
                ->schema([
                    Repeater::make('variants')
                        ->hiddenLabel()
                        ->relationship()
                        ->columns(['default' => 2])
                        ->schema([
                            TextInput::make('color')->label('Colour')->placeholder('e.g. Gold')->maxLength(50),
                            TextInput::make('size')->placeholder('e.g. Small')->maxLength(50),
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
}
