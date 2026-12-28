{{-- One ticket: the problem, the customer, and everything staff did about it. Built from the order page's parts (rd-od). --}}
@php
    use App\Filament\Resources\Customers\CustomerResource;
    use App\Filament\Resources\Orders\OrderResource;
    use App\Models\SupportTicketNote;
    use App\Support\Phone;
    use Filament\Support\Facades\FilamentTimezone;
    use Illuminate\Support\Facades\Storage;

    /** @var \App\Models\SupportTicket $record */
    $record->loadMissing(['order.items', 'customer', 'assignee', 'creator', 'notes.admin']);
    $time = fn ($date): string => $date->timezone(FilamentTimezone::get())->format('j M, g:i A');
@endphp

<div class="rd-od">
    <section class="rd-od-card">
        <div class="rd-od-top-line">
            <x-filament::badge size="lg" :color="$record->problem->getColor()">{{ $record->problem->getLabel() }}</x-filament::badge>
            <x-filament::badge size="lg" :color="$record->isOpen() ? 'warning' : 'success'">{{ $record->isOpen() ? 'Open' : 'Solved' }}</x-filament::badge>
        </div>

        <p class="rd-tk-text">{{ $record->details }}</p>

        @if ($record->photos)
            <div class="rd-tk-photos">
                @foreach ($record->photos as $photo)
                    @php($url = Storage::disk('local')->temporaryUrl($photo, now()->addMinutes(30)))
                    <a href="{{ $url }}" target="_blank" aria-label="Open photo {{ $loop->iteration }}"><img src="{{ $url }}" alt="" loading="lazy" /></a>
                @endforeach
            </div>
        @endif

        <p class="rd-od-by">
            Added by {{ $record->creator?->name ?? 'staff' }}, {{ $time($record->created_at) }}<br />
            Handled by <strong>{{ $record->assignee?->name ?? 'nobody yet' }}</strong>
        </p>
    </section>

    <section class="rd-od-card">
        <h2 class="rd-od-heading">Customer</h2>
        <p class="rd-od-name">
            @if ($record->customer)
                <a href="{{ CustomerResource::getUrl('view', ['record' => $record->customer]) }}" class="underline decoration-dotted underline-offset-4">{{ $record->customer_name }}</a>
            @else
                {{ $record->customer_name }}
            @endif
        </p>

        @if ($record->customer_phone)
            <div class="rd-od-copy-line">
                <p class="rd-od-phone">{{ Phone::format($record->customer_phone) }}</p>
                @include('filament.orders.copy', ['text' => $record->customer_phone, 'label' => 'Copy number'])
            </div>
            <div class="rd-od-contact">
                <x-filament::button tag="a" :href="'tel:' . $record->customer_phone" icon="heroicon-m-phone" color="gray">Call</x-filament::button>
                <x-filament::button tag="a" :href="'https://wa.me/' . Phone::toInternational($record->customer_phone)" target="_blank" icon="heroicon-m-chat-bubble-left-right" color="success" outlined>WhatsApp</x-filament::button>
            </div>
        @endif

        @if ($record->order)
            <div class="rd-od-address">
                <p class="rd-od-label">Order</p>
                <a href="{{ OrderResource::getUrl('view', ['record' => $record->order]) }}" class="rd-tk-order">
                    <span>
                        <strong>{{ $record->order->number }}</strong> · ৳{{ number_format($record->order->total) }}<br />
                        @foreach ($record->order->items as $item)
                            {{ $item->product_name }} × {{ $item->quantity }}@if (! $loop->last), @endif
                        @endforeach
                    </span>
                    <x-filament::badge :color="$record->order->status->getColor()">{{ $record->order->status->getLabel() }}</x-filament::badge>
                </a>
            </div>
        @endif
    </section>

    <section class="rd-od-card">
        <h2 class="rd-od-heading">What we did</h2>
        @forelse ($record->notes as $note)
            <div class="rd-tk-note">
                <p class="rd-od-label">
                    @if ($note->type === SupportTicketNote::SOLVED)
                        <strong class="text-success-600 dark:text-success-400">Solved</strong> ·
                    @elseif ($note->type === SupportTicketNote::REOPENED)
                        <strong class="text-warning-600 dark:text-warning-400">Opened again</strong> ·
                    @endif
                    {{ $note->admin?->name ?? 'Staff' }} · {{ $time($note->created_at) }}
                </p>
                @if ($note->text)
                    <p class="rd-tk-text">{{ $note->text }}</p>
                @endif
            </div>
        @empty
            <p class="rd-od-muted">Nothing yet. Use “Add note” after each call.</p>
        @endforelse
    </section>
</div>
