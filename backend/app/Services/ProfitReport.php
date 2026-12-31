<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * What the shop really earned between two days in Dhaka, both included: the profit of the
 * Sales Report minus the expenses of those days. Delivery is in neither, by the owner's choice;
 * courier money the shop pays itself is written as an expense.
 */
class ProfitReport
{
    private SalesReport $sales;

    /** @var Collection<int, object{day: string, category: string, amount: int}> */
    private Collection $expenses;

    public function __construct(
        private readonly CarbonImmutable $from,
        private readonly CarbonImmutable $to,
    ) {
        $this->sales = new SalesReport($from, $to);
        $this->expenses = Expense::query()
            ->where('spent_on', '>=', $from->toDateString())
            ->where('spent_on', '<', $to->addDay()->toDateString())
            ->toBase()
            ->get(['spent_on', 'category', 'amount'])
            ->map(fn (object $row): object => (object) ['day' => substr($row->spent_on, 0, 10), 'category' => $row->category, 'amount' => (int) $row->amount]);
    }

    /**
     * products - discount - cost - unknown = profit, and profit - expenses = net.
     *
     * @return array{products: int, discount: int, cost: int, unknown: int, uncosted: int, profit: int, expenses: int, net: int} unknown: money from pieces without a buy price
     */
    public function totals(): array
    {
        $sales = $this->sales->totals();
        $cost = $this->sales->cost();
        $expenses = (int) $this->expenses->sum('amount');

        return [
            'products' => $sales['products'],
            'discount' => $sales['discount'],
            'cost' => $cost,
            'unknown' => $sales['products'] - $sales['discount'] - $cost - $sales['profit'],
            'uncosted' => $sales['uncosted'],
            'profit' => $sales['profit'],
            'expenses' => $expenses,
            'net' => $sales['profit'] - $expenses,
        ];
    }

    /** Most money first. @return Collection<string, int> keyed by the category's label */
    public function byCategory(): Collection
    {
        return $this->expenses->groupBy('category')
            ->mapWithKeys(fn (Collection $rows, string $category): array => [ExpenseCategory::from($category)->getLabel() => (int) $rows->sum('amount')])
            ->sortDesc();
    }

    /** The same days, weeks or months as the Sales Report. @return array<array{label: string, profit: int, expenses: int, net: int}> */
    public function timeline(): array
    {
        $sales = $this->sales->timeline();

        return array_map(function (array $span, array $row): array {
            [$label, $start, $end] = $span;
            $expenses = (int) $this->expenses->whereBetween('day', [$start->toDateString(), $end->toDateString()])->sum('amount');

            return ['label' => $label, 'profit' => $row['profit'], 'expenses' => $expenses, 'net' => $row['profit'] - $expenses];
        }, SalesReport::spans($this->from, $this->to), $sales);
    }
}
