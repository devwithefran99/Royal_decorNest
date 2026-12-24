{{-- Copies `text`. The clipboard only exists on https or localhost, so elsewhere the button is hidden. --}}
<button
    type="button"
    class="rd-od-copy"
    x-data="{ copied: false }"
    x-show="window.navigator.clipboard"
    x-on:click="window.navigator.clipboard.writeText(@js($text)); copied = true; setTimeout(() => copied = false, 1500)"
    aria-label="{{ $label }}"
>
    <span x-show="! copied"><x-filament::icon icon="heroicon-m-clipboard-document" /></span>
    <span x-show="copied" x-cloak>Copied</span>
</button>
