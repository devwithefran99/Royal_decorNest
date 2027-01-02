<?php

namespace App\Filament\Resources\Products;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Deleting hides a product everywhere; nothing is lost, so it can always be brought back. */
class ProductActions
{
    public static function delete(): Action
    {
        return Action::make('delete')
            ->label('Delete product')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (Product $record): bool => ProductResource::canDelete($record) && ! $record->trashed())
            ->requiresConfirmation()
            ->modalHeading(fn (Product $record): string => "Delete {$record->name}?")
            ->modalDescription(function (Product $record): string {
                $stock = (int) $record->variants->sum('stock');

                return ($stock ? "⚠ {$stock} still in stock. " : '')
                    .'It leaves the website and your lists. Old orders and reports stay as they are. You can bring it back from the Deleted tab.';
            })
            ->modalSubmitActionLabel('Yes, delete it')
            ->modalCancelActionLabel('Keep product')
            ->action(function (Product $record): void {
                $record->delete();
                Notification::make()->title("{$record->name} deleted")->success()->send();
            });
    }

    public static function restore(): Action
    {
        return Action::make('restore')
            ->label('Bring back')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (Product $record): bool => ProductResource::canDelete($record) && $record->trashed())
            ->action(function (Product $record): void {
                $record->restore();
                Notification::make()->title("{$record->name} is back")->success()->send();
            });
    }
}
