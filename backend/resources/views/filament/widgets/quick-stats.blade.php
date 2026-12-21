<x-filament-widgets::widget>
    <div class="grid h-full grid-cols-2 gap-3 sm:gap-4 lg:gap-6">
        @foreach ($stats as $stat)
            <div class="rd-card flex flex-col p-4 sm:p-5">
                <span class="rd-icon rd-icon-{{ $stat['tone'] }}">
                    <x-filament::icon :icon="$stat['icon']" />
                </span>
                <p class="rd-text mt-3 text-[13px] font-medium sm:mt-4 sm:text-sm">{{ $stat['label'] }}</p>
                <p class="rd-heading mt-1 text-xl font-semibold tabular-nums sm:text-2xl">{{ number_format($stat['value']) }}</p>
                <p @class([
                    'mt-1 flex items-center gap-1 text-xs font-medium',
                    'text-emerald-600 dark:text-emerald-400' => $stat['up'] === true,
                    'text-rose-600 dark:text-rose-400' => $stat['up'] === false,
                    'rd-text' => $stat['up'] === null,
                ])>
                    @if ($stat['up'] === true)
                        <x-filament::icon icon="heroicon-m-arrow-trending-up" class="h-4 w-4" />
                    @elseif ($stat['up'] === false)
                        <x-filament::icon icon="heroicon-m-arrow-trending-down" class="h-4 w-4" />
                    @endif
                    {{ $stat['note'] }}
                </p>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>
