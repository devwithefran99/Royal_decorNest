{{-- On an order's page: its tickets, and a button to add one. --}}
@php
    use App\Filament\Resources\SupportTickets\SupportTicketResource;
@endphp

<div class="rd-od-address">
    @foreach ($order->tickets as $ticket)
        <a href="{{ SupportTicketResource::getUrl('view', ['record' => $ticket]) }}" class="rd-tk-order mb-2">
            <span><strong>{{ $ticket->number }}</strong> · {{ $ticket->problem->getLabel() }}</span>
            <x-filament::badge :color="$ticket->isOpen() ? 'warning' : 'success'">{{ $ticket->isOpen() ? 'Open' : 'Solved' }}</x-filament::badge>
        </a>
    @endforeach
    <x-filament::button tag="a" :href="SupportTicketResource::getUrl('create', ['order' => $order->id])" icon="heroicon-m-lifebuoy" color="gray" class="min-h-11 w-full">Report a problem</x-filament::button>
</div>
