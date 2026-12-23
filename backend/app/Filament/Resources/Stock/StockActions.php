<?php

namespace App\Filament\Resources\Stock;

use App\Enums\StockReason;
use App\Exceptions\ShopRuleException;
use App\Models\ProductVariant;
use App\Services\StockService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Add, remove and correct stock by hand. Sales change it by themselves. */
class StockActions
{
    public static function add(): Action
    {
        return Action::make('addStock')
            ->label('Add stock')
            ->icon(Heroicon::OutlinedPlus)
            ->color('success')
            ->modalWidth('sm')
            ->modalSubmitActionLabel('Add')
            ->schema([self::number('quantity', 'How many came in?', 1), self::note()])
            ->action(self::run(fn (ProductVariant $record, array $data) => app(StockService::class)
                ->change($record, (int) $data['quantity'], StockReason::Purchase, note: $data['note'] ?? null)));
    }

    public static function remove(): Action
    {
        return Action::make('removeStock')
            ->label('Remove stock')
            ->icon(Heroicon::OutlinedMinus)
            ->color('danger')
            ->modalWidth('sm')
            ->modalDescription('Not for sales. Enter a sale as an order.')
            ->modalSubmitActionLabel('Remove')
            ->schema([
                self::number('quantity', 'How many?', 1),
                ToggleButtons::make('reason')
                    ->options([StockReason::Damage->value => 'Damaged', StockReason::Lost->value => 'Lost'])
                    ->default(StockReason::Damage->value)
                    ->inline()
                    ->required(),
                self::note(),
            ])
            ->action(self::run(fn (ProductVariant $record, array $data) => app(StockService::class)
                ->change($record, -(int) $data['quantity'], StockReason::from($data['reason']), note: $data['note'] ?? null)));
    }

    public static function count(): Action
    {
        return Action::make('correctCount')
            ->label('Correct count')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('gray')
            ->modalWidth('sm')
            ->modalDescription(fn (ProductVariant $record): string => "The system says {$record->stock}. Count what is on the shelf.")
            ->modalSubmitActionLabel('Save count')
            ->schema([self::number('quantity', 'How many are really there?', 0), self::note()])
            ->action(self::run(fn (ProductVariant $record, array $data) => app(StockService::class)
                ->setCount($record, (int) $data['quantity'], $data['note'] ?? null)));
    }

    private static function number(string $name, string $label, int $min): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->integer()->minValue($min)->maxValue(100000)->required()->autofocus();
    }

    private static function note(): TextInput
    {
        return TextInput::make('note')->placeholder('Optional')->maxLength(255);
    }

    private static function run(Closure $change): Closure
    {
        return function (ProductVariant $record, array $data, Action $action) use ($change): void {
            try {
                $change($record, $data);
            } catch (ShopRuleException $e) {
                Notification::make()->title($e->getMessage())->danger()->send();
                $action->halt();
            }

            Notification::make()->title("Now {$record->stock} in stock")->success()->send();
        };
    }
}
