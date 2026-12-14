<x-layouts.admin title="Dziennik audytu">
    <section class="panel">
        <form class="admin-filters" method="get" action="{{ route('admin.audit') }}">
            <label>Moduł <select name="module"><option value="">Wszystkie dostępne</option>
                @foreach(\App\Modules\Administration\AuditProjection::MODULES as $value => $label)
                    <option value="{{ $value }}" @selected(request('module') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <x-ui.field name="operation" label="Operacja" :value="request('operation')" maxlength="64" />
            <x-ui.field name="object" label="Typ obiektu" :value="request('object')" maxlength="48" />
            <x-ui.field name="record" label="Identyfikator rekordu" :value="request('record')" maxlength="72" />
            <x-ui.field name="operator" type="number" label="ID operatora" :value="request('operator')" min="1" />
            <x-ui.field name="correlation" label="Korelacja" :value="request('correlation')" maxlength="96" />
            <x-ui.field name="since" label="Od dnia" type="date" :value="request('since')" />
            <x-ui.field name="until" label="Do dnia" type="date" :value="request('until')" />
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        @can('admin.audit.export')
            <p><a class="text-link" href="{{ route('admin.audit.export', $filters) }}">Eksportuj do 10 000 pasujących zdarzeń CSV</a></p>
        @endcan
        <ul class="admin-rows">
            @forelse($rows as $row)
                <li>
                    <strong>{{ $row->operation }}</strong>
                    <span>{{ \App\Modules\Administration\AuditProjection::MODULES[$row->module] }} · {{ $row->object_type }} · {{ $row->object_key ?? '—' }}</span>
                    <span>{{ $row->actor_id ? 'Operator '.$row->actor_id : 'System' }} · {{ \Illuminate\Support\Carbon::parse($row->occurred_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i:s') }}</span>
                    @if($row->reason && $row->module === 'accounts')<p>{{ $row->reason }}</p>@endif
                    @if($row->fields || ($row->reason && $row->module !== 'accounts') || $row->result || $row->correlation)
                        <details>
                            <summary>{{ $row->correlation ?? 'Pola zdarzenia' }}</summary>
                            @if($row->result)<p>Wynik · {{ $row->result === 'success' ? 'Zapisano' : $row->result }}</p>@endif
                            @if($row->fields)<code class="admin-break">{{ $row->fields }}</code>@endif
                            @if($row->reason && $row->module !== 'accounts')<p>{{ $row->reason }}</p>@endif
                        </details>
                    @endif
                </li>
            @empty
                <li>Brak zdarzeń spełniających filtry w dostępnym zakresie.</li>
            @endforelse
        </ul>
        <div class="admin-actions">
            @if(request('cursor_time'))<a class="text-link" href="{{ route('admin.audit', $filters) }}">Najnowsze w tym zakresie</a>@endif
            @if($cursor)<a class="text-link" href="{{ route('admin.audit', $filters + $cursor) }}">Starsze zdarzenia</a>@endif
        </div>
    </section>
</x-layouts.admin>
