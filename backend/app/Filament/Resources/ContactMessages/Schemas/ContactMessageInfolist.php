<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\ContactMessage;
use App\Support\Phone;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** The message first, then who sent it and what happened to it. */
class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Message')
                    ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                    ->schema([
                        TextEntry::make('message')
                            ->hiddenLabel()
                            // Keep the sender's line breaks (text is escaped first)
                            ->formatStateUsing(fn (string $state): string => nl2br(e($state)))
                            ->html()
                            ->extraAttributes(['class' => 'rd-message-body'])
                            ->copyable()
                            ->copyMessage('Message copied'),
                        TextEntry::make('admin_note')
                            ->label('Internal note')
                            ->icon(Heroicon::OutlinedPencilSquare)
                            ->color('warning')
                            ->visible(fn (ContactMessage $record): bool => filled($record->admin_note)),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 2]),

                Section::make('From')
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('phone')
                            ->label('Mobile number')
                            ->formatStateUsing(fn (string $state): ?string => Phone::format($state))
                            ->icon(Heroicon::OutlinedPhone)
                            ->url(fn (ContactMessage $record): string => 'tel:'.$record->phone)
                            ->copyable()
                            ->copyableState(fn (ContactMessage $record): string => $record->phone)
                            ->copyMessage('Number copied'),
                        TextEntry::make('email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->copyable()
                            ->placeholder('Not given'),
                        TextEntry::make('customer.name')
                            ->label('Customer account')
                            ->icon(Heroicon::OutlinedIdentification)
                            ->color('primary')
                            ->url(fn (ContactMessage $record): ?string => $record->customer
                                ? CustomerResource::getUrl('view', ['record' => $record->customer])
                                : null)
                            ->placeholder('No account (guest)'),
                    ])
                    ->columnSpan(1),

                Section::make('Status')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('status')
                            ->formatStateUsing(fn (string $state): string => ContactMessage::STATUSES[$state] ?? $state)
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                ContactMessage::NEW => 'danger',
                                ContactMessage::READ => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('read_at')
                            ->label('Opened')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->helperText(fn (ContactMessage $record): ?string => $record->reader ? 'by '.$record->reader->name : null)
                            ->placeholder('Not yet'),
                        TextEntry::make('replied_at')
                            ->label('Replied')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->helperText(fn (ContactMessage $record): ?string => $record->replier ? 'by '.$record->replier->name : null)
                            ->placeholder('Not yet'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
