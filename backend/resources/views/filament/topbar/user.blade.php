@php
    $admin = auth('admin')->user();
@endphp

@if ($admin)
    <span class="rd-user-text hidden text-end sm:block">
        <span class="rd-heading block text-sm leading-tight font-semibold">{{ $admin->name }}</span>
        <span class="rd-text block text-xs leading-tight">{{ str($admin->role)->replace('_', ' ')->title() }}</span>
    </span>
@endif
