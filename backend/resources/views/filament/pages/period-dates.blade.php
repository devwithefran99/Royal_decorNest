@if ($period === 'custom')
    <label class="rd-text grid gap-1 text-xs font-medium">
        From
        <input type="date" class="rd-input" wire:model.live.debounce.600ms="from" max="{{ $today }}" />
    </label>
    <label class="rd-text grid gap-1 text-xs font-medium">
        To
        <input type="date" class="rd-input" wire:model.live.debounce.600ms="to" max="{{ $today }}" />
    </label>
@endif
