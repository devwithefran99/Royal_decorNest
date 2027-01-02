{{-- The top of a card: $icon, $tone, $title and $note. --}}
<div class="flex items-start gap-3">
    <span class="rd-icon rd-icon-{{ $tone }}"><x-filament::icon :icon="$icon" /></span>
    <div class="min-w-0">
        <h2 class="rd-heading font-semibold">{{ $title }}</h2>
        <p class="rd-text mt-0.5 text-xs leading-relaxed">{{ $note }}</p>
    </div>
</div>
