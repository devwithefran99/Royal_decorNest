<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Order;
use App\Support\Phone;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make()
                ->columns(['default' => 2, 'md' => 4])
                ->schema([
                    TextEntry::make('status')->badge(),
                    TextEntry::make('is_manual')
                        ->label('Entered by')
                        ->state(fn (Order $record): string => $record->is_manual ? 'Manual' : 'Customer')
                        ->badge()
                        ->color('gray')
                        ->helperText(fn (Order $record): ?string => $record->admin?->name),
                    TextEntry::make('channel.name')->label('Sold on'),
                    TextEntry::make('created_at')->label('Date')->dateTime('j M Y, g:i A'),
                ])
                ->columnSpanFull(),

            Section::make('Products')
                ->icon(Heroicon::OutlinedShoppingBag)
                ->schema([
                    View::make('filament.orders.lines'),
                ])
                ->columnSpan(['default' => 1, 'lg' => 2]),

            Section::make('Customer')
                ->icon(Heroicon::OutlinedUser)
                ->schema([
                    TextEntry::make('customer_name')
                        ->label('Name')
                        ->placeholder('Walk-in customer')
                        ->url(fn (Order $record): ?string => $record->customer ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                    TextEntry::make('manual_customer')
                        ->hiddenLabel()
                        ->state('Manual')
                        ->badge()
                        ->color('gray')
                        ->visible(fn (Order $record): bool => (bool) $record->customer?->is_manual),
                    TextEntry::make('customer_phone')
                        ->label('Mobile number')
                        ->formatStateUsing(fn (?string $state): ?string => Phone::format($state))
                        ->copyable()
                        ->copyableState(fn (Order $record): ?string => $record->customer_phone)
                        ->visible(fn (Order $record): bool => filled($record->customer_phone)),
                    TextEntry::make('address')
                        ->copyable()
                        ->visible(fn (Order $record): bool => filled($record->address)),
                    TextEntry::make('note')
                        ->visible(fn (Order $record): bool => filled($record->note)),
                ])
                ->columnSpan(1),
        ]);
    }
}
