<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Resources\Customers\CustomerActions;
use App\Models\Customer;
use App\Support\Phone;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Phone-first list: on a phone each customer is one compact card
 * (initials, name, number, status); wider screens add email and dates.
 */
class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Search name, phone or email')
            ->columns([
                Split::make([
                    TextColumn::make('initials')
                        ->state(fn (Customer $record): string => $record->initials())
                        ->extraAttributes(['class' => 'rd-avatar'])
                        ->grow(false),
                    Stack::make([
                        TextColumn::make('name')
                            ->weight(FontWeight::SemiBold)
                            ->searchable()
                            ->sortable(),
                        TextColumn::make('phone')
                            ->formatStateUsing(fn (?string $state): ?string => Phone::format($state))
                            ->icon(Heroicon::OutlinedPhone)
                            ->color('gray')
                            ->searchable()
                            ->placeholder('No phone'),
                    ])->space(1),
                    TextColumn::make('email')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->color('gray')
                        ->searchable()
                        ->placeholder('No email')
                        ->visibleFrom('lg'),
                    Stack::make([
                        TextColumn::make('created_at')
                            ->label('Joined')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->color('gray')
                            ->sortable(),
                        TextColumn::make('last_login_at')
                            ->label('Last sign-in')
                            ->since()
                            ->prefix('Seen ')
                            ->color('gray')
                            ->size('xs')
                            ->placeholder('Never signed in'),
                    ])->visibleFrom('md'),
                    TextColumn::make('manual')
                        ->state(fn (Customer $record): ?string => $record->is_manual ? 'Manual' : null)
                        ->extraAttributes(['class' => 'me-1.5'])
                        ->badge()
                        ->color('gray')
                        ->grow(false),
                    TextColumn::make('status')
                        ->state(fn (Customer $record): string => $record->isBlocked() ? 'Blocked' : 'Active')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'Blocked' ? 'danger' : 'success')
                        ->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                Filter::make('joined')
                    ->schema([
                        DatePicker::make('from')->label('Joined from')->native(false),
                        DatePicker::make('until')->label('Joined until')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(fn (array $data): ?string => match (true) {
                        filled($data['from'] ?? null) && filled($data['until'] ?? null) => "Joined {$data['from']} – {$data['until']}",
                        filled($data['from'] ?? null) => "Joined from {$data['from']}",
                        filled($data['until'] ?? null) => "Joined until {$data['until']}",
                        default => null,
                    }),
                Filter::make('no_phone')
                    ->label('Without phone number')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNull('phone')),
            ])
            ->recordUrl(fn (Customer $record): string => route('filament.admin.resources.customers.view', $record))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Open profile'),
                    CustomerActions::call(),
                    CustomerActions::whatsapp(),
                    CustomerActions::block(),
                    CustomerActions::unblock(),
                ])->icon(Heroicon::EllipsisVertical)->tooltip('Actions'),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No customers yet')
            ->emptyStateDescription('When someone creates an account on the website, they show up here.');
    }
}
