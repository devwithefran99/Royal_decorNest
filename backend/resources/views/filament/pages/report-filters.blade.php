{{-- Days and sales channel, for a report page with ChoosesDays and $channel. --}}
<div class="grid gap-3">
    @include('filament.pages.period')

    <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-end">
        @include('filament.pages.period-dates')

        <label class="rd-text col-span-2 grid gap-1 text-xs font-medium sm:w-56">
            Sold from
            <select class="rd-input" wire:model.live="channel">
                <option value="">All pages and shop</option>
                @foreach ($channels as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <p class="rd-text text-sm">
        <strong class="rd-heading">{{ $days }}</strong>, compared with {{ $previousDays }}
    </p>
</div>
