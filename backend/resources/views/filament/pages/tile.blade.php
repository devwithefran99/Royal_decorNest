{{-- One number with an icon: $label, $value, $note, $icon and $tone (gold, green, sky or rose). --}}
<div class="rd-card min-w-0 p-4 sm:p-5">
    <span class="rd-icon rd-icon-{{ $tone }}"><x-filament::icon :icon="$icon" /></span>
    <p class="rd-text mt-3 text-[13px] font-medium sm:text-sm">{{ $label }}</p>
    <p class="rd-heading mt-1 text-xl font-semibold break-words sm:text-2xl">{{ $value }}</p>
    <p class="rd-text mt-1 text-xs">{{ $note }}</p>
</div>
