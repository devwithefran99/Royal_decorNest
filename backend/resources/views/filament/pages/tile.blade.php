{{-- One number with an icon: $label, $value, $note, $icon and $tone (gold, green, sky or rose).
    With $trend, the change in percent is shown too; null when there is nothing to compare with. --}}
<div class="rd-card min-w-0 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-2">
        <span class="rd-icon rd-icon-{{ $tone }}"><x-filament::icon :icon="$icon" /></span>
        @if ($trend ?? null)
            <span class="rd-trend rd-product-pill rd-product-pill-{{ $trend > 0 ? 'green' : 'red' }}">
                <x-filament::icon :icon="$trend > 0 ? 'heroicon-m-arrow-up' : 'heroicon-m-arrow-down'" />
                <span class="sr-only">{{ $trend > 0 ? 'Up' : 'Down' }}</span>{{ number_format(abs($trend)) }}%
            </span>
        @endif
    </div>
    <p class="rd-text mt-3 text-[13px] font-medium sm:text-sm">{{ $label }}</p>
    <p class="rd-heading mt-1 text-xl font-semibold break-words sm:text-2xl">{{ $value }}</p>
    <p class="rd-text mt-1 text-xs">{{ $note }}</p>
</div>
