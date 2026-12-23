<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Support\Phone;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/** Customer profile: one column on phones, two on wider screens. */
class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Account blocked')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->iconColor('danger')
                    ->description(fn (Customer $record): string => 'Blocked '.$record->blocked_at?->diffForHumans().'. This customer cannot sign in.')
                    ->schema([
                        TextEntry::make('block_reason')
                            ->label('Reason')
                            ->placeholder('No reason given'),
                    ])
                    ->visible(fn (Customer $record): bool => $record->isBlocked())
                    ->columnSpanFull(),

                Section::make('Contact')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('name')
                            ->weight(FontWeight::SemiBold),
                        TextEntry::make('status')
                            ->state(fn (Customer $record): string => $record->isBlocked() ? 'Blocked' : 'Active')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'Blocked' ? 'danger' : 'success'),
                        TextEntry::make('manual')
                            ->label('Added by')
                            ->state('Manual')
                            ->badge()
                            ->color('gray')
                            ->helperText('Staff added this customer with an order. No website account.')
                            ->visible(fn (Customer $record): bool => $record->is_manual)
                            ->columnSpanFull(),
                        TextEntry::make('phone')
                            ->label('Mobile number')
                            ->formatStateUsing(fn (?string $state): ?string => Phone::format($state))
                            ->icon(Heroicon::OutlinedPhone)
                            ->url(fn (Customer $record): ?string => $record->phone ? 'tel:'.$record->phone : null)
                            ->copyable()
                            ->copyableState(fn (Customer $record): ?string => $record->phone)
                            ->copyMessage('Number copied')
                            ->placeholder('Not given'),
                        TextEntry::make('email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->copyable()
                            ->copyMessage('Email copied')
                            ->placeholder('Not given'),
                        TextEntry::make('address')
                            ->label('Delivery address')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->state(fn (Customer $record): ?string => implode(', ', array_filter([$record->address, $record->area, $record->district])) ?: null)
                            ->placeholder('Not given')
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 2]),

                Section::make('Account')
                    ->icon(Heroicon::OutlinedClock)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Joined')
                            ->dateTime('j M Y, g:i A')
                            ->helperText(fn (Customer $record): string => $record->created_at->diffForHumans()),
                        TextEntry::make('last_login_at')
                            ->label('Last sign-in')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->placeholder('Never'),
                        TextEntry::make('id')
                            ->label('Customer ID')
                            ->formatStateUsing(fn (int $state): string => '#'.str_pad((string) $state, 5, '0', STR_PAD_LEFT))
                            ->color('gray'),
                    ])
                    ->columnSpan(1),
            ]);
    }
}
