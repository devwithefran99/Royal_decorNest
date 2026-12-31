{{-- The days to choose from, for a page with ChoosesDays. --}}
<div class="flex flex-wrap gap-2" role="group" aria-label="Period">
    @foreach ($this::PERIODS as $key => $label)
        <button
            type="button"
            wire:click="choosePeriod('{{ $key }}')"
            aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
            @class(['rd-chip', 'rd-chip-on' => $period === $key])
        >
            {{ $label }}
        </button>
    @endforeach
</div>
