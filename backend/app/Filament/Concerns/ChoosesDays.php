<?php

namespace App\Filament\Concerns;

use Carbon\CarbonImmutable;
use Throwable;

/** Days in Dhaka for a page of numbers. The page itself has $period, $from and $to, each with #[Url]. */
trait ChoosesDays
{
    public const PERIODS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'week' => 'Last 7 days',
        'month' => 'This month',
        'last_month' => 'Last month',
        'custom' => 'Choose dates',
    ];

    private const MAX_DAYS = 366;

    /** "Choose dates" starts from the days on the screen. */
    public function choosePeriod(string $period): void
    {
        if ($period === 'custom' && $this->period !== 'custom') {
            [$from, $to] = $this->range();
            $this->from = $from->toDateString();
            $this->to = $to->toDateString();
        }
        $this->period = $period;
    }

    /** The days shown, then the days they are compared with. @return array<CarbonImmutable> */
    private function range(): array
    {
        $today = $this->today();
        $month = $today->startOfMonth();

        [$from, $to] = match ($this->period) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [$today->subDays(6), $today],
            'last_month' => [$month->subMonth(), $month->subDay()],
            'custom' => $this->customRange(),
            default => [$month, $today],
        };

        return [$from, $to, ...match ($this->period) {
            'today', 'yesterday', 'week', 'custom' => [$from->subDays((int) $from->diffInDays($to) + 1), $from->subDay()],
            'last_month' => [$from->subMonth(), $from->subDay()],
            // 1–15 December next to 1–15 November
            default => [$from->subMonth(), $to->subMonthNoOverflow()],
        }];
    }

    /** Dates come from the browser or the address bar: put in order, not after today, at most a year. */
    private function customRange(): array
    {
        $today = $this->today();
        $to = ($this->date($this->to) ?? $today)->min($today);
        $from = ($this->date($this->from) ?? $to)->min($today);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from->max($to->subDays(self::MAX_DAYS - 1)), $to];
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^20\d\d-\d\d-\d\d$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'Asia/Dhaka')->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Dhaka')->startOfDay();
    }
}
