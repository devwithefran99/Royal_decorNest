<?php

namespace App\Filament\Resources\Stock\RelationManagers;

use App\Filament\Resources\StockMovements\StockMovementsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'History';

    protected static bool $isLazy = false;

    /** Listening is enough: Livewire renders the table again. */
    #[On('stock-changed')]
    public function refreshHistory(): void {}

    public function table(Table $table): Table
    {
        return StockMovementsTable::configure($table, showProduct: false);
    }
}
