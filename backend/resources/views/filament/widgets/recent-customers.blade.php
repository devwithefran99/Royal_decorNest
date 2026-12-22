@php
    $tones = ['rd-icon-gold', 'rd-icon-green', 'rd-icon-sky', 'rd-icon-rose'];
@endphp

<x-filament-widgets::widget>
    <div class="rd-card h-full p-5 sm:p-6">
        <div class="flex items-center justify-between">
            <h3 class="rd-heading text-base font-semibold">Recent Customers</h3>
            <span class="rd-text text-xs">Latest {{ $customers->count() }}</span>
        </div>

        @if ($customers->isEmpty())
            <div class="flex flex-col items-center py-12 text-center">
                <span class="rd-icon rd-icon-gold h-12! w-12! rounded-full!">
                    <x-filament::icon icon="heroicon-o-user-group" />
                </span>
                <p class="rd-heading mt-4 text-sm font-medium">No customers yet</p>
                <p class="rd-text mt-1 text-xs">New signups from the website will appear here.</p>
            </div>
        @else
            <ul class="mt-5 space-y-4">
                @foreach ($customers as $customer)
                    <li>
                        <a href="{{ \App\Filament\Resources\Customers\CustomerResource::getUrl('view', ['record' => $customer]) }}" class="-mx-2 flex items-center gap-3 rounded-lg px-2 py-1.5 transition hover:bg-primary-500/8">
                            <span class="rd-icon {{ $tones[$customer->id % count($tones)] }} rounded-full! text-sm font-semibold">
                                {{ $customer->initials() }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="rd-heading block truncate text-sm font-medium">{{ $customer->name }}</span>
                                <span class="rd-text block truncate text-xs">{{ \App\Support\Phone::format($customer->phone) ?? $customer->email }}</span>
                            </span>
                            <span class="rd-text shrink-0 text-xs">{{ $customer->created_at->diffForHumans(short: true) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
