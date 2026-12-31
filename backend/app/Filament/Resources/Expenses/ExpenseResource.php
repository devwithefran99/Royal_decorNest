<?php

namespace App\Filament\Resources\Expenses;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** What the shop spends. App\Services\ProfitReport takes it off the profit. */
class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Expenses';

    protected static ?string $modelLabel = 'expense';

    protected static ?string $slug = 'expenses';

    protected static ?int $navigationSort = 2;

    /** Salaries and rent are not for all staff, the same as the buy price. */
    public static function canAccess(): bool
    {
        return (bool) auth('admin')->user()?->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('amount')
                ->label('How much')
                ->numeric()->integer()->minValue(1)->maxValue(10000000)
                ->prefix('৳')
                ->required(),
            Select::make('category')
                ->label('What for')
                ->options(ExpenseCategory::class)
                ->helperText('Do not write products you bought to sell. Their buy price already comes off the profit.')
                ->native()
                ->live()
                ->required(),
            DatePicker::make('spent_on')
                ->label('Date')
                ->default(fn (): string => now('Asia/Dhaka')->toDateString())
                ->maxDate(fn (): string => now('Asia/Dhaka')->toDateString())
                ->validationMessages(['before_or_equal' => 'The date cannot be after today.'])
                ->required(),
            Select::make('method')
                ->label('Paid with')
                ->options(PaymentMethod::class)
                ->default(PaymentMethod::Cash)
                ->native()
                ->required(),
            TextInput::make('note')
                ->label('Note')
                ->placeholder('e.g. December rent')
                ->maxLength(255)
                ->required(fn (Get $get): bool => in_array($get('category'), [ExpenseCategory::Other, ExpenseCategory::Other->value], true))
                ->validationMessages(['required' => 'Write what it was for.']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('admin'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('spent_on')->orderByDesc('id'))
            ->searchPlaceholder('Search note')
            // Above the list, so nobody scrolls for it on a phone. Follows the search and filters.
            ->heading(fn (ManageExpenses $livewire): string => 'Total: ৳'.number_format((int) $livewire->getFilteredTableQuery()->sum('amount')))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('category')->weight(FontWeight::SemiBold),
                        TextColumn::make('note')->searchable()->wrap(),
                        TextColumn::make('spent_on')
                            ->formatStateUsing(fn (Expense $record): string => implode(' · ', array_filter([
                                $record->spent_on->format('j M Y'), $record->method->getLabel(), $record->admin?->name,
                            ])))
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1),
                    TextColumn::make('amount')
                        ->formatStateUsing(fn (int $state): string => '৳'.number_format($state))
                        ->weight(FontWeight::Bold)
                        ->alignEnd()
                        ->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                SelectFilter::make('category')->label('What for')->options(ExpenseCategory::class),
                SelectFilter::make('month')
                    ->options(self::months(...))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) ($data['value'] ?? '')),
                        function (Builder $query) use ($data): void {
                            $month = CarbonImmutable::parse("{$data['value']}-01");
                            $query->where('spent_on', '>=', $month->toDateString())->where('spent_on', '<', $month->addMonth()->toDateString());
                        },
                    )),
            ])
            ->recordActions([
                // Delete is inside the form: row buttons are hidden on phones
                EditAction::make()->extraModalFooterActions([
                    DeleteAction::make()->cancelParentActions(),
                ]),
            ])
            ->recordAction('edit')
            ->paginated([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedArrowTrendingDown)
            ->emptyStateHeading('No expenses here')
            ->emptyStateDescription('Add rent, salaries, ads and other costs to see what the shop really earns.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageExpenses::route('/')];
    }

    /** Months that have an expense, newest first. @return array<string, string> */
    private static function months(): array
    {
        return Expense::query()->distinct()->orderByDesc('spent_on')->toBase()->pluck('spent_on')
            ->mapWithKeys(fn (string $day): array => [substr($day, 0, 7) => CarbonImmutable::parse($day)->format('F Y')])
            ->all();
    }
}
