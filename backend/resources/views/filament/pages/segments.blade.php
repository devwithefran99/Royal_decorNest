{{-- A few choices for one property of the page: $property, $options (value => label), $chosen and $label. --}}
<div class="rd-seg mt-4" role="group" aria-label="{{ $label }}">
    @foreach ($options as $value => $text)
        <button type="button" wire:click="$set('{{ $property }}', '{{ $value }}')" aria-pressed="{{ (string) $chosen === (string) $value ? 'true' : 'false' }}">{{ $text }}</button>
    @endforeach
</div>
