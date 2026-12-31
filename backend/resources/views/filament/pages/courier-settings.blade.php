<x-filament-panels::page>
    <section class="rd-od-card">
        <div class="rd-od-top-line">
            <h2 class="rd-od-heading">Steadfast</h2>
            <x-filament::badge :color="$hasKeys ? 'success' : 'gray'">{{ $hasKeys ? 'Keys are set' : 'No keys yet' }}</x-filament::badge>
        </div>
        <dl class="rd-od-sums">
            <div><dt>Sending parcels</dt><dd>{{ $canSend ? 'On' : 'Off' }}</dd></div>
            <div><dt>Parcels on the way</dt><dd>{{ $open }}</dd></div>
            <div><dt>Last automatic check</dt><dd>{{ $checked ?? 'Not yet' }}</dd></div>
        </dl>
    </section>

    @if (! $hasKeys)
        <section class="rd-od-note">
            <x-filament::icon icon="heroicon-m-key" />
            <p>Write STEADFAST_API_KEY and STEADFAST_SECRET_KEY in the server's .env file. They are never shown here.</p>
        </section>
    @elseif (! $canSend)
        <section class="rd-od-note">
            <x-filament::icon icon="heroicon-m-lock-closed" />
            <p><strong>This is not the live website.</strong> Parcels cannot be sent from here, so a test never becomes a real parcel.</p>
        </section>
    @elseif ($late)
        <section class="rd-od-note rd-od-warning">
            <x-filament::icon icon="heroicon-m-exclamation-triangle" />
            <p><strong>The hourly check is not running.</strong> Orders are not marked Delivered by themselves. Ask your developer to check the cron job on the server.</p>
        </section>
    @endif
</x-filament-panels::page>
