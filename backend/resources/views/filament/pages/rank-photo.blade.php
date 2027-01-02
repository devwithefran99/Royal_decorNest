{{-- A product's photo in a list: $image, a path on the public disk or null. --}}
<span class="rd-product-photo">
    @if ($image)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}" alt="" loading="lazy" />
    @else
        <x-filament::icon icon="heroicon-o-photo" />
    @endif
</span>
