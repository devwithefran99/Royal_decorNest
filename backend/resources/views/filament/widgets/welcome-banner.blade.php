<x-filament-widgets::widget>
    <div class="rd-card relative h-full overflow-hidden">
        <div class="flex h-full flex-col sm:flex-row sm:items-center">
            <div class="flex-1 p-5 sm:p-6 sm:pe-0">
                <h2 class="text-base font-semibold sm:text-lg text-primary-700 dark:text-primary-300">
                    {{ $greeting }}, {{ $name ?: 'Admin' }}! ✨
                </h2>
                <p class="rd-text mt-3 max-w-md text-sm leading-relaxed">
                    @if ($newToday > 0)
                        <span class="rd-heading font-semibold">{{ $newToday }} new {{ str('customer')->plural($newToday) }}</span>
                        joined Royal DecorNest today. Here is how your shop is doing.
                    @else
                        Here is how Royal DecorNest is doing. Products and orders will show up here once they are added.
                    @endif
                </p>
                <x-filament::button
                    tag="a"
                    :href="$websiteUrl"
                    target="_blank"
                    size="sm"
                    outlined
                    icon="heroicon-m-arrow-top-right-on-square"
                    icon-position="after"
                    class="mt-5"
                >
                    View website
                </x-filament::button>
            </div>

            {{-- Decor illustration: vase, lamp and gift in the shop's gold --}}
            <div class="hidden shrink-0 self-end px-6 sm:block" aria-hidden="true">
                <svg viewBox="0 0 220 150" class="h-36 w-auto">
                    <defs>
                        <linearGradient id="rd-g1" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0" stop-color="#f3cf55" />
                            <stop offset="1" stop-color="#c9961c" />
                        </linearGradient>
                        <linearGradient id="rd-g2" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0" stop-color="#3b3428" />
                            <stop offset="1" stop-color="#17140f" />
                        </linearGradient>
                    </defs>
                    <ellipse cx="110" cy="142" rx="100" ry="6" fill="#c9961c" opacity=".15" />
                    {{-- lamp --}}
                    <path d="M26 46h48l-10-30H36z" fill="url(#rd-g1)" />
                    <rect x="48" y="46" width="4" height="76" fill="url(#rd-g2)" />
                    <ellipse cx="50" cy="132" rx="20" ry="8" fill="url(#rd-g2)" />
                    <rect x="34" y="122" width="32" height="10" rx="5" fill="url(#rd-g2)" />
                    {{-- vase --}}
                    <path d="M98 50c0-6 5-8 14-8s14 2 14 8c0 8-8 10-8 20 0 12 26 22 26 52 0 12-14 18-32 18s-32-6-32-18c0-30 26-40 26-52 0-10-8-12-8-20z" fill="url(#rd-g2)" />
                    <path d="M88 110c14 5 34 5 48 0" stroke="#e5b52e" stroke-width="3" fill="none" />
                    <path d="M112 42c-4-14-14-22-24-26M112 42c2-16 10-26 20-30M112 42c6-10 16-14 26-14" stroke="#94680f" stroke-width="2.5" fill="none" stroke-linecap="round" />
                    <circle cx="88" cy="16" r="5" fill="#f3cf55" />
                    <circle cx="132" cy="12" r="5" fill="#e5b52e" />
                    <circle cx="138" cy="28" r="4" fill="#f3cf55" />
                    {{-- gift --}}
                    <rect x="158" y="96" width="50" height="44" rx="4" fill="url(#rd-g1)" />
                    <rect x="154" y="86" width="58" height="14" rx="3" fill="#94680f" />
                    <rect x="179" y="86" width="8" height="54" fill="#17140f" opacity=".75" />
                    <path d="M183 86c-10-14-24-12-22-4 2 6 14 4 22 4zm0 0c10-14 24-12 22-4-2 6-14 4-22 4z" fill="#17140f" opacity=".75" />
                </svg>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
