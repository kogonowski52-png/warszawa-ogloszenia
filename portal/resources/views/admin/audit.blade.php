<x-layouts.admin title="Dziennik audytu">
    <section class="panel account-panel">
        <h2>Konta i działania administracyjne</h2>
        @if($accountEvents->isEmpty())
            <p class="meta">Brak zdarzeń kont.</p>
        @else
            <div class="table-scroll" tabindex="0" role="region" aria-label="Audyt kont">
                <table class="users-table">
                    <caption>Ostatnie zdarzenia kont</caption>
                    <thead><tr><th scope="col">Zdarzenie</th><th scope="col">Wykonał</th><th scope="col">Konto</th><th scope="col">Czas</th></tr></thead>
                    <tbody>
                        @foreach($accountEvents as $event)
                            @php($decision = $event->details ? json_decode($event->details, true) : [])
                            <tr><th scope="row">{{ \App\Modules\Identity\AccountAudit::label($event->kind) }}
                                @if(isset($decision['reason']))<small>{{ $decision['reason'] }}</small>@endif</th>
                                <td>{{ $event->operator ?? 'System' }}</td><td>{{ $event->account ?? '—' }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $accountEvents->links('components.ui.pagination') }}
        @endif
    </section>
    <section class="panel account-panel">
        <h2>Zdarzenia systemowe</h2>
        @if($events->isEmpty())
            <p class="meta">Zdarzenia kontrolne pojawią się po przebiegu kolejki.</p>
        @else
            <table>
                <caption>Ostatnie zdarzenia (Europe/Warsaw)</caption>
                <thead><tr><th scope="col">Zdarzenie</th><th scope="col">Czas</th></tr></thead>
                <tbody>
                    @foreach($events as $event)
                        <tr><td>{{ $event->kind === 'queue_probe' ? 'Kontrola kolejki' : $event->kind }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i:s') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            {{ $events->links('components.ui.pagination') }}
        @endif
    </section>
</x-layouts.admin>
