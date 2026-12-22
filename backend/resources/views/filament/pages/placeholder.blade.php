<x-filament-panels::page>
    <div class="rd-card rd-placeholder">
        <div class="rd-icon rd-icon-gold rd-placeholder-icon">
            @if ($icon = $this::getPageIcon())
                <x-filament::icon :icon="$icon" />
            @endif
        </div>
        <p class="rd-heading rd-placeholder-title">{{ $this->getTitle() }}</p>
        <p class="rd-text rd-placeholder-text">This page is coming soon.</p>
    </div>
</x-filament-panels::page>
