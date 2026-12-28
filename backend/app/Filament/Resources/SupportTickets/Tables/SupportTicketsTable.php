<?php

namespace App\Filament\Resources\SupportTickets\Tables;

use App\Enums\TicketProblem;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\SupportTicket;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Each ticket is a card on phones: who, what happened, who handles it and how long it waits. */
class SupportTicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignee', 'order']))
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search ticket, order, name or phone')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('customer_name')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(['number', 'customer_name', 'customer_phone']),
                        TextColumn::make('details')->limit(90)->color('gray')->wrap()->searchable(),
                        TextColumn::make('info')
                            ->state(fn (SupportTicket $record): string => implode(' · ', array_filter([
                                $record->number, $record->order?->number, $record->assignee->name ?? 'Nobody yet',
                            ])))
                            ->size('xs')
                            ->color('gray')
                            ->searchable(query: fn (Builder $query, string $search): Builder => $query
                                ->orWhereRelation('order', 'number', 'like', '%'.addcslashes($search, '%_\\').'%')),
                    ])->space(1),
                    Stack::make([
                        TextColumn::make('created_at')
                            ->since()
                            ->dateTimeTooltip('j M Y, g:i A')
                            ->size('xs')
                            ->color(fn (SupportTicket $record): string => $record->isLate() ? 'danger' : 'gray')
                            ->alignEnd(),
                        TextColumn::make('problem')->badge()->alignEnd(),
                        TextColumn::make('solved_at')
                            ->formatStateUsing(fn (): string => 'Solved')
                            ->badge()
                            ->color('success')
                            ->alignEnd(),
                    ])->space(2)->grow(false),
                ])->from('xs'),
            ])
            ->filters([
                SelectFilter::make('problem')->options(TicketProblem::class),
                SelectFilter::make('assigned_to')->label('Handled by')->relationship('assignee', 'name'),
            ])
            ->recordUrl(fn (SupportTicket $record): string => SupportTicketResource::getUrl('view', ['record' => $record]))
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedLifebuoy)
            ->emptyStateHeading('No tickets here')
            ->emptyStateDescription('When a customer has a problem, add it with “New ticket”.');
    }
}
