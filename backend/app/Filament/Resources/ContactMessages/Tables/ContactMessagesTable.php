<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Filament\Resources\ContactMessages\ContactMessageActions;
use App\Models\ContactMessage;
use App\Support\Phone;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Inbox list. On phones each message is a card: initials, name, first
 * lines of the message and time; unread ones are bold with a gold edge.
 */
class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Search name, phone or message')
            ->recordClasses(fn (ContactMessage $record): ?string => $record->isNew() ? 'rd-unread' : null)
            ->columns([
                Split::make([
                    TextColumn::make('initials')
                        ->state(fn (ContactMessage $record): string => str($record->name)->explode(' ')->filter()->take(2)
                            ->map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
                        ->extraAttributes(['class' => 'rd-avatar'])
                        ->grow(false),
                    Stack::make([
                        TextColumn::make('name')
                            ->weight(fn (ContactMessage $record): FontWeight => $record->isNew() ? FontWeight::Bold : FontWeight::Medium)
                            ->searchable(),
                        TextColumn::make('message')
                            ->limit(90)
                            ->color('gray')
                            ->wrap()
                            ->searchable(),
                        TextColumn::make('phone')
                            ->formatStateUsing(fn (string $state): ?string => Phone::format($state))
                            ->icon(Heroicon::OutlinedPhone)
                            ->size('xs')
                            ->color('gray')
                            ->searchable(),
                    ])->space(1),
                    Stack::make([
                        TextColumn::make('created_at')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->size('xs')
                            ->color('gray')
                            ->alignEnd()
                            ->sortable(),
                        TextColumn::make('status')
                            ->formatStateUsing(fn (string $state): string => ContactMessage::STATUSES[$state] ?? $state)
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                ContactMessage::NEW => 'danger',
                                ContactMessage::READ => 'warning',
                                default => 'success',
                            })
                            ->alignEnd(),
                    ])->space(2)->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                Filter::make('customer')
                    ->label('From registered customers')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('customer_id')),
                Filter::make('has_note')
                    ->label('Has an internal note')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('admin_note')),
            ])
            ->recordUrl(fn (ContactMessage $record): string => route('filament.admin.resources.contact-messages.view', $record))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Open'),
                    ContactMessageActions::whatsapp(),
                    ContactMessageActions::call(),
                    ContactMessageActions::markReplied(),
                    ContactMessageActions::markNew(),
                ])->icon(Heroicon::EllipsisVertical)->tooltip('Actions'),
            ])
            ->toolbarActions([
                BulkAction::make('markReplied')
                    ->label('Mark replied')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->action(function (Collection $records): void {
                        $records->each->markReplied(Filament::auth()->id());

                        Notification::make()->title($records->count().' marked as replied')->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedInboxStack)
            ->emptyStateHeading('No messages here')
            ->emptyStateDescription('Messages from the website’s Contact page show up here.');
    }
}
