<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageExpenses extends ManageRecords
{
    protected static string $resource = ExpenseResource::class;

    public function getSubheading(): ?string
    {
        return 'Rent, salaries, ads and other costs. Only the super admin sees this.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add expense')];
    }
}
