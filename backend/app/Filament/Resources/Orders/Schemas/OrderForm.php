<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SalesChannel;
use App\Services\OrderService;
use App\Support\Phone;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

/**
 * New order, made for a phone: where, what, who. Picking a product fills the
 * price; typing a known mobile number fills the name and address.
 */
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Where is the sale?')
                ->compact()
                ->schema([
                    ToggleButtons::make('sales_channel_id')
                        ->hiddenLabel()
                        ->validationAttribute('page or shop')
                        ->options(self::channels(...))
                        ->default(fn (): ?int => self::lastChannel())
                        ->inline()
                        ->live()
                        ->required(),
                ]),

            Section::make('Products')
                ->compact()
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->columns(['default' => 2])
                        ->schema([
                            Select::make('product_variant_id')
                                ->hiddenLabel()
                                ->validationAttribute('product')
                                ->placeholder('Search name, code, colour…')
                                ->options(fn (): array => self::variants(''))
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => self::variants($search))
                                ->getOptionLabelUsing(fn ($value): ?string => ($v = ProductVariant::with('product')->find($value)) ? self::variantLabel($v) : null)
                                ->live()
                                ->afterStateUpdated(fn (?string $state, Set $set) => $set('unit_price', ProductVariant::with('product')->find($state)?->product->sellingPrice()))
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('quantity')
                                ->numeric()->integer()->minValue(1)->maxValue(10000)
                                ->default(1)
                                ->required()
                                ->live(debounce: 500),
                            TextInput::make('unit_price')
                                ->label('Price each')
                                ->numeric()->integer()->minValue(0)->maxValue(10000000)
                                ->prefix('৳')
                                ->required()
                                ->live(debounce: 500)
                                ->helperText(self::lineTotal(...)),
                        ])
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->deletable(fn (?array $state): bool => count($state ?? []) > 1)
                        ->addActionLabel('Add another product'),
                ]),

            Section::make('Customer')
                ->compact()
                ->description(fn (Get $get): ?string => self::isShop($get) ? 'Optional for a shop sale.' : null)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('customer_phone')
                        ->label('Mobile number')
                        ->tel()
                        ->telRegex('/.*/') // checked below, so Bangla digits work too
                        ->placeholder('01XXXXXXXXX')
                        ->required(fn (Get $get): bool => ! self::isShop($get))
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && ! Phone::normalize($value)) {
                                $fail('Enter a valid mobile number, like 01712345678.');
                            }
                        })
                        ->live(onBlur: true)
                        ->afterStateUpdated(self::fillCustomer(...))
                        ->helperText(fn (?string $state): ?string => self::customerHint($state)),
                    TextInput::make('customer_name')
                        ->label('Name')
                        ->maxLength(100)
                        ->required(fn (Get $get): bool => ! self::isShop($get)),
                    Textarea::make('address')
                        ->label('Full address')
                        ->placeholder('House, road, area, district')
                        ->rows(2)
                        ->maxLength(OrderService::ADDRESS_MAX)
                        ->required()
                        ->hidden(self::isShop(...))
                        ->columnSpanFull(),
                    ToggleButtons::make('zone')
                        ->label('Delivery')
                        ->options(OrderService::ZONES)
                        ->helperText('Suburbs: Savar, Keraniganj, Dhamrai, Dohar, Nawabganj.')
                        ->default('inside')
                        ->inline()
                        ->live()
                        ->afterStateUpdated(fn (?string $state, Set $set) => $set('delivery_charge', OrderService::DELIVERY[$state] ?? 0))
                        ->required()
                        ->hidden(self::isShop(...)),
                    TextInput::make('delivery_charge')
                        ->numeric()->integer()->minValue(0)->maxValue(100000)
                        ->prefix('৳')
                        ->default(OrderService::DELIVERY['inside'])
                        ->required()
                        ->live(debounce: 500)
                        ->hidden(self::isShop(...)),
                ]),

            Section::make('Advance')
                ->compact()
                ->description('Only if the customer already paid something.')
                ->columns(['default' => 1, 'md' => 2])
                ->hidden(self::isShop(...))
                ->schema([
                    TextInput::make('advance')
                        ->label('Advance received')
                        ->numeric()->integer()->minValue(0)
                        ->maxValue(fn (Get $get, $livewire): int => self::total($get) - self::credit($get, $livewire))
                        ->validationMessages(['max' => 'The advance cannot be more than the total.'])
                        ->prefix('৳')
                        ->live(debounce: 500)
                        ->columnSpanFull(),
                    ToggleButtons::make('advance_method')
                        ->label('How did it come?')
                        ->options(PaymentMethod::class)
                        ->inline()
                        ->live()
                        ->required()
                        ->visible(self::hasAdvance(...)),
                    TextInput::make('advance_trx')
                        ->label('Transaction number')
                        ->helperText('Optional')
                        ->maxLength(50)
                        ->autocomplete(false)
                        ->visible(fn (Get $get): bool => self::hasAdvance($get)
                            && ! in_array($get('advance_method'), [PaymentMethod::Cash, PaymentMethod::Cash->value], true)),
                ]),

            Section::make('Discount or note')
                ->compact()
                ->collapsed()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('discount')
                        ->numeric()->integer()->minValue(0)
                        ->prefix('৳')
                        ->live(debounce: 500),
                    TextInput::make('note')->maxLength(500),
                ]),

            Section::make()
                ->compact()
                ->schema([
                    TextEntry::make('total_preview')
                        ->label('Total to collect')
                        ->state(fn (Get $get, $livewire): string => '৳'.number_format(max(0, self::total($get) - self::credit($get, $livewire) - self::advance($get))))
                        ->helperText(function (Get $get, $livewire): ?string {
                            $paid = array_filter(['paid before' => self::credit($get, $livewire), 'advance' => self::advance($get)]);

                            return $paid ? 'Total ৳'.number_format(self::total($get)).collect($paid)->map(fn (int $amount, string $name): string => " − {$name} ৳".number_format($amount))->implode('') : null;
                        })
                        ->size(TextSize::Large)
                        ->weight(FontWeight::Bold),
                ]),
        ]);
    }

    public static function isShop(Get $get): bool
    {
        $id = $get('sales_channel_id');

        return filled($id) && (bool) SalesChannel::find($id)?->isShop();
    }

    /** A replacement may stay on the channel of its first order, also when that is the website. @return array<int, string> */
    private static function channels(mixed $livewire): array
    {
        $first = $livewire instanceof CreateOrder ? $livewire->exchangeReturn()?->order->sales_channel_id : null;

        return SalesChannel::forStaff()->when($first, fn ($query) => $query->orWhere('id', $first))->orderBy('id')->pluck('name', 'id')->all();
    }

    /** What the customer paid on the first order, when this one replaces it. */
    private static function credit(Get $get, mixed $livewire): int
    {
        return $livewire instanceof CreateOrder ? min($livewire->exchangeReturn()?->creditLeft() ?? 0, self::total($get)) : 0;
    }

    /** The one this admin used last, so repeat orders need one tap less. */
    private static function lastChannel(): ?int
    {
        $last = Order::where('admin_id', auth('admin')->id())->where('is_manual', true)->latest('id')->value('sales_channel_id');

        return SalesChannel::forStaff()->whereKey($last)->value('id');
    }

    /** @return array<int, string> */
    private static function variants(string $search): array
    {
        return ProductVariant::with('product')
            ->ofActiveProducts()
            ->matching($search)
            // Things we can sell come first
            ->orderByRaw('stock = 0')
            ->latest('id')
            ->limit(30)
            ->get()
            ->mapWithKeys(fn (ProductVariant $v): array => [$v->id => self::variantLabel($v)])
            ->all();
    }

    private static function variantLabel(ProductVariant $variant): string
    {
        $stock = $variant->stock === 0 ? 'finished' : "{$variant->stock} left";

        return "{$variant->fullName()} · {$stock}";
    }

    private static function findCustomer(?string $phone): ?Customer
    {
        $phone = Phone::normalize($phone);

        return $phone ? Customer::where('phone', $phone)->first() : null;
    }

    private static function fillCustomer(?string $state, Set $set): void
    {
        $customer = self::findCustomer($state);

        if (! $customer) {
            return;
        }

        $last = $customer->orders()->whereNotNull('address')->latest('id')->first();
        $set('customer_name', $customer->name);
        $set('address', $last?->address ?? implode(', ', array_filter([$customer->address, $customer->area, $customer->district])));

        if ($zone = $last?->zone ?? ($customer->district ? ($customer->district === 'Dhaka' ? 'inside' : 'outside') : null)) {
            $set('zone', $zone);
            $set('delivery_charge', OrderService::DELIVERY[$zone]);
        }
    }

    private static function customerHint(?string $phone): ?string
    {
        $customer = self::findCustomer($phone);

        return match (true) {
            ! $customer => null,
            $customer->isBlocked() => '⚠ Blocked customer'.($customer->block_reason ? ": {$customer->block_reason}" : ''),
            default => 'Known customer · '.$customer->orders()->count().' orders before',
        };
    }

    private static function advance(Get $get): int
    {
        return self::isShop($get) ? 0 : (int) $get('advance');
    }

    private static function hasAdvance(Get $get): bool
    {
        return self::advance($get) > 0;
    }

    /** Shown under the price when more than one is sold: "2 × ৳1,500 = ৳3,000". */
    private static function lineTotal(Get $get): ?string
    {
        $quantity = (int) $get('quantity');
        $price = (int) $get('unit_price');

        return $quantity > 1 && $price > 0
            ? "{$quantity} × ৳".number_format($price).' = ৳'.number_format($quantity * $price)
            : null;
    }

    private static function total(Get $get): int
    {
        $items = collect($get('items') ?? [])->sum(fn (array $i): int => (int) ($i['quantity'] ?? 0) * (int) ($i['unit_price'] ?? 0));
        $delivery = self::isShop($get) ? 0 : (int) $get('delivery_charge');

        return max(0, $items + $delivery - (int) $get('discount'));
    }
}
