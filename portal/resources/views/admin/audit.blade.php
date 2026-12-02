<x-layouts.admin title="Dziennik audytu">
    <div class="panel">
        @if($events->isEmpty())
            <x-ui.empty title="Brak zdarzeń" description="Zdarzenia kontrolne pojawią się po przebiegu kolejki." />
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
    </div>
</x-layouts.admin>
