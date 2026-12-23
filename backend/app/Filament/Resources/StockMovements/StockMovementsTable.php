<?php

namespace App\Filament\Resources\StockMovements;

use App\Enums\StockReason;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\StockMovement;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Stock history, used for all products and for one product's own page. */
class StockMovementsTable
{
    public static function configure(Table $table, bool $showProduct = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variant.product', 'order', 'admin']))
            ->defaultSort('id', 'desc')
            ->columns([
                Split::make([
                    TextColumn::make('change')
                        ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                        ->badge()
                        ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')
                        ->extraAttributes(['class' => 'me-3'])
                        ->grow(false),
                    Stack::make([
                        ...($showProduct ? [
                            TextColumn::make('variant')
                                ->state(fn (StockMovement $record): string => $record->variant->fullName())
                                ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('variant', fn (Builder $q) => $q->matching($search)))
                                ->weight(FontWeight::SemiBold),
                        ] : []),
                        TextColumn::make('type')
                            ->formatStateUsing(fn (StockMovement $record): string => implode(' · ', array_filter([
                                $record->type->getLabel(), $record->order?->number, $record->note,
                            ]))),
                        TextColumn::make('created_at')
                            ->formatStateUsing(fn (StockMovement $record): string => $record->created_at->timezone('Asia/Dhaka')->format('j M, g:i A')
                                .($record->admin ? ' · '.$record->admin->name : ''))
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1),
                    TextColumn::make('balance_after')
                        ->formatStateUsing(fn (int $state): string => "{$state} left")
                        ->color('gray')
                        ->alignEnd()
                        ->grow(false),
                ])->from('xs'),
            ])
            ->filters([SelectFilter::make('type')->label('Reason')->options(StockReason::class)])
            ->recordUrl(fn (StockMovement $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading('No stock changes yet');
    }
}
