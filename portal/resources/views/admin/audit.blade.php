<x-layouts.admin title="Dziennik audytu">
    <section class="panel">
        <h2>Operacje centralnej administracji</h2>
        <form class="admin-filters" method="get" action="{{ route('admin.audit') }}">
            <x-ui.field name="operation" label="Operacja" :value="request('operation')" maxlength="64" />
            <x-ui.field name="object" label="Typ obiektu" :value="request('object')" maxlength="48" />
            <x-ui.field name="operator" type="number" label="ID operatora" :value="request('operator')" min="1" />
            <x-ui.field name="correlation" label="Korelacja" :value="request('correlation')" maxlength="26" />
            <x-ui.field name="since" label="Od dnia" type="date" :value="request('since')" />
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        @can('admin.audit.export')
            <p><a class="text-link" href="{{ route('admin.audit.export', request()->only(['operation', 'object', 'operator', 'correlation', 'since'])) }}">Eksportuj do 10 000 pasujących zdarzeń CSV</a></p>
        @endcan
        <ul class="admin-rows">
            @forelse($administrative as $row)
                <li>
                    <strong>{{ $row->operation }}</strong>
                    <span>{{ $row->object_type }} · {{ $row->object_key }}</span>
                    <span>{{ $row->operator ?? 'Nieaktywne konto' }} · {{ \Illuminate\Support\Carbon::parse($row->occurred_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i:s') }}</span>
                    <details>
                        <summary>{{ $row->correlation }}</summary>
                        <p>Wynik · {{ $row->result === 'success' ? 'Zapisano' : $row->result }}</p>
                        <code class="admin-break">{{ $row->fields }}</code>
                        @if($row->reason)<p>{{ $row->reason }}</p>@endif
                    </details>
                </li>
            @empty
                <li>Brak zdarzeń spełniających filtry.</li>
            @endforelse
        </ul>
        {{ $administrative->links('components.ui.pagination') }}
    </section>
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
