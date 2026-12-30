<?php

namespace App\Filament\Resources\Coupons;

use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use UnitEnum;

/** Codes for the website checkout. A used one is switched off, not deleted: its orders still point to it. */
class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Coupons';

    protected static ?string $modelLabel = 'coupon';

    protected static ?string $slug = 'coupons';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 2])->components([
            TextInput::make('code')
                ->label('Coupon code')
                ->helperText('What customers type. Letters and numbers only.')
                ->placeholder('e.g. EID20')
                ->required()
                ->maxLength(20)
                ->autocomplete(false)
                ->extraInputAttributes(['class' => 'uppercase'])
                ->rule(fn (?Coupon $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $code = Coupon::cleanCode($value);

                    if (! preg_match('/^[A-Z0-9]{3,20}$/', $code)) {
                        $fail('Use 3 to 20 English letters and numbers.');
                    } elseif (Coupon::where('code', $code)->whereKeyNot($record?->id)->exists()) {
                        $fail('This code already exists.');
                    }
                })
                ->columnSpanFull(),
            ToggleButtons::make('type')
                ->label('Discount')
                ->options([Coupon::PERCENT => '%', Coupon::AMOUNT => '৳'])
                ->default(Coupon::PERCENT)
                ->inline()
                ->live()
                ->required()
                ->columnSpanFull(),
            TextInput::make('value')
                ->label(fn (Get $get): string => self::isPercent($get) ? 'How many % off' : 'How many taka off')
                ->validationAttribute('discount')
                ->numeric()->integer()->minValue(1)
                ->maxValue(fn (Get $get): int => self::isPercent($get) ? 99 : 1000000)
                ->prefix(fn (Get $get): string => self::isPercent($get) ? '%' : '৳')
                ->required()
                ->columnSpanFull(),
            TextInput::make('min_subtotal')
                ->label('Smallest order')
                ->helperText('Products only, without delivery. Empty = any order.')
                ->numeric()->integer()->minValue(1)->maxValue(10000000)
                ->prefix('৳')
                ->columnSpanFull(),
            DatePicker::make('starts_on')
                ->label('Starts')
                ->helperText('Empty = now'),
            DatePicker::make('ends_on')
                ->label('Last day')
                ->helperText('Empty = until you stop it')
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if (filled($value) && filled($get('starts_on')) && Carbon::parse($value)->lt(Carbon::parse($get('starts_on')))) {
                        $fail('The last day cannot be before the start.');
                    }
                }),
            TextInput::make('usage_limit')
                ->label('How many orders can use it')
                ->helperText('Empty = no limit. Cancelled orders are not counted.')
                ->numeric()->integer()->minValue(1)->maxValue(1000000)
                ->columnSpanFull(),
            Toggle::make('once_per_customer')
                ->label('Once per customer')
                ->helperText('Checked by mobile number.')
                ->default(true)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('On')
                ->default(true)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('uses'))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search code')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('code')->weight(FontWeight::Bold)->searchable(),
                        TextColumn::make('value')->formatStateUsing(fn (Coupon $record): string => $record->label()),
                        TextColumn::make('rules')->state(self::rules(...))->size('xs')->color('gray')->wrap(),
                    ])->space(1),
                    TextColumn::make('status')
                        ->state(fn (Coupon $record): string => self::status($record)[0])
                        ->badge()
                        ->color(fn (Coupon $record): string => self::status($record)[1])
                        ->grow(false),
                ])->from('xs'),
            ])
            ->recordActions([
                // Delete is inside the form: row buttons are hidden on phones
                EditAction::make()->extraModalFooterActions([
                    DeleteAction::make()->cancelParentActions(),
                ]),
            ])
            ->recordAction('edit')
            ->paginated([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedTicket)
            ->emptyStateHeading('No coupons yet')
            ->emptyStateDescription('Add a code and share it with your customers.');
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Coupon && ! $record->orders()->exists();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageCoupons::route('/')];
    }

    private static function isPercent(Get $get): bool
    {
        return $get('type') === Coupon::PERCENT;
    }

    /** "Used 3 of 100 · Orders from ৳1,000 · until 5 Jan" */
    private static function rules(Coupon $coupon): string
    {
        return implode(' · ', array_filter([
            "Used {$coupon->uses_count}".($coupon->usage_limit ? ' of '.number_format($coupon->usage_limit) : ''),
            $coupon->min_subtotal ? 'Orders from ৳'.number_format($coupon->min_subtotal) : null,
            $coupon->ends_on ? 'until '.$coupon->ends_on->format('j M Y') : null,
        ]));
    }

    /** @return array{string, string} label and colour */
    private static function status(Coupon $coupon): array
    {
        return match (true) {
            ! $coupon->is_active => ['Off', 'gray'],
            $coupon->hasEnded() => ['Ended', 'gray'],
            $coupon->isUsedUp() => ['Used up', 'warning'],
            $coupon->starts_on?->toDateString() > now('Asia/Dhaka')->toDateString() => ['From '.$coupon->starts_on->format('j M'), 'info'],
            default => ['On', 'success'],
        };
    }
}
