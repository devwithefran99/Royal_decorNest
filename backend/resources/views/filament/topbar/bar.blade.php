{{-- Topbar content (rendered before the user menu): logo on mobile, date on desktop,
     then "View website" and the day/night switch. --}}
<div class="rd-topbar">
    <div class="rd-topbar-start">
        <a href="{{ filament()->getHomeUrl() }}" class="lg:hidden" aria-label="Royal DecorNest admin home">
            <img src="{{ asset('images/logo.webp') }}" alt="Royal DecorNest" class="h-9 w-auto" />
        </a>

        <span class="rd-date-pill">
            <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4 text-primary-600 dark:text-primary-400" />
            {{ now()->format('l, d F Y') }}
        </span>
    </div>

    <div class="rd-topbar-actions">
        <a
            href="{{ config('app.frontend_url') }}"
            target="_blank"
            rel="noreferrer"
            class="rd-topbar-btn rd-topbar-btn-text"
            title="Open the website"
        >
            <x-filament::icon icon="heroicon-o-globe-alt" class="h-5 w-5" />
            <span class="hidden md:inline">View website</span>
        </a>

        <button
            type="button"
            x-data
            x-on:click="window.dispatchEvent(new CustomEvent('theme-changed', { detail: $store.theme === 'dark' ? 'light' : 'dark' }))"
            x-bind:aria-label="$store.theme === 'dark' ? 'Switch to day mode' : 'Switch to night mode'"
            x-bind:title="$store.theme === 'dark' ? 'Day mode' : 'Night mode'"
            class="rd-topbar-btn rd-theme-toggle"
        >
            <span class="rd-theme-icon rd-theme-sun"><x-filament::icon icon="heroicon-o-sun" class="h-5 w-5" /></span>
            <span class="rd-theme-icon rd-theme-moon"><x-filament::icon icon="heroicon-o-moon" class="h-5 w-5" /></span>
        </button>

        <span class="rd-topbar-divider" aria-hidden="true"></span>
    </div>
</div>
