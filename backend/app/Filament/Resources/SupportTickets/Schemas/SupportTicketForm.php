<?php

namespace App\Filament\Resources\SupportTickets\Schemas;

use App\Enums\TicketProblem;
use App\Models\Admin;
use App\Models\Order;
use App\Support\Phone;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/** Short, for typing on a phone during a call. Choosing the order fills the customer. */
class SupportTicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Who has the problem?')
                ->compact()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('order_id')
                        ->label('Order')
                        ->placeholder('Search order, name or phone')
                        ->helperText('Leave empty if it is not about an order.')
                        ->options(fn (): array => self::orders(''))
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => self::orders($search))
                        ->getOptionLabelUsing(fn ($value): ?string => ($order = Order::find($value)) ? self::orderLabel($order) : null)
                        ->live()
                        ->afterStateUpdated(function (mixed $state, Set $set): void {
                            foreach (self::customerOf(Order::find($state)) as $field => $value) {
                                $set($field, $value);
                            }
                        })
                        ->columnSpanFull(),
                    TextInput::make('customer_name')
                        ->label('Name')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('customer_phone')
                        ->label('Mobile number')
                        ->tel()
                        ->telRegex('/.*/') // checked below, so Bangla digits work too
                        ->placeholder('01XXXXXXXXX')
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && ! Phone::normalize($value)) {
                                $fail('Enter a valid mobile number, like 01712345678.');
                            }
                        }),
                ]),

            Section::make('What is the problem?')
                ->compact()
                ->schema([
                    ToggleButtons::make('problem')
                        ->hiddenLabel()
                        ->validationAttribute('problem')
                        ->options(TicketProblem::class)
                        ->inline()
                        ->required(),
                    Textarea::make('details')
                        ->placeholder('What did the customer say?')
                        ->rows(4)
                        ->maxLength(2000)
                        ->required(),
                    // Customers' photos stay private: only signed-in staff get a link
                    FileUpload::make('photos')
                        ->helperText('Up to 4, for example the broken product.')
                        ->image()
                        ->multiple()
                        ->maxFiles(4)
                        ->appendFiles()
                        ->disk('local')
                        ->directory('tickets')
                        ->visibility('private')
                        ->maxSize(5120)
                        ->automaticallyResizeImagesMode('contain')
                        ->automaticallyResizeImagesToWidth('1200')
                        ->automaticallyResizeImagesToHeight('1200')
                        ->automaticallyUpscaleImagesWhenResizing(false),
                    Select::make('assigned_to')
                        ->label('Who will handle it?')
                        ->options(fn (?int $state): array => Admin::where('is_active', true)->when($state, fn (Builder $query) => $query->orWhere('id', $state))->orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn (): ?int => auth('admin')->id())
                        ->placeholder('Nobody yet'),
                ]),
        ]);
    }

    /** @return array<string, ?string> */
    public static function customerOf(?Order $order): array
    {
        return array_filter(['customer_name' => $order?->customer_name, 'customer_phone' => $order?->customer_phone]);
    }

    /** @return array<int, string> */
    private static function orders(string $search): array
    {
        $like = '%'.addcslashes(trim($search), '%_\\').'%';
        $phone = Phone::normalize($search);

        return Order::query()
            ->where(fn (Builder $query) => $query
                ->where('number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $phone ?? $like))
            ->latest('id')
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (Order $order): array => [$order->id => self::orderLabel($order)])
            ->all();
    }

    private static function orderLabel(Order $order): string
    {
        return implode(' · ', array_filter([$order->number, $order->customer_name, $order->status->getLabel()]));
    }
}
