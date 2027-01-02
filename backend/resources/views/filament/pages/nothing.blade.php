{{-- When a card has nothing to show: $icon, $title and $note. --}}
<div class="flex flex-col items-center px-4 py-10 text-center">
    <span class="rd-icon rd-icon-gold h-12! w-12! rounded-full!"><x-filament::icon :icon="$icon" /></span>
    <p class="rd-heading mt-4 text-sm font-medium">{{ $title }}</p>
    <p class="rd-text mt-1 text-xs">{{ $note }}</p>
</div>
