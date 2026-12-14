<x-layouts.admin title="Historia zadania">
    @php($date = static fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i:s') : '—')
    <p><a class="text-link" href="{{ route('admin.queues') }}">Wróć do kolejki</a></p>
    <div class="admin-workspace-grid">
        <section class="panel">
            <h2>{{ \App\Modules\System\QueueHistory::TYPES[$row->job_type] }}</h2>
            <p class="admin-break">{{ $row->correlation }}</p>
            <dl class="stats">
                <div><dt>Status</dt><dd>{{ \App\Modules\System\QueueHistory::STATES[$row->state] }}</dd></div>
                <div><dt>Próby</dt><dd>{{ $row->attempts }}</dd></div>
                <div><dt>Rozpoczęcie</dt><dd>{{ $date($row->started_at) }}</dd></div>
                <div><dt>Zakończenie</dt><dd>{{ $date($row->finished_at) }}</dd></div>
                @if($row->duration_ms !== null)<div><dt>Czas próby</dt><dd>{{ $row->duration_ms }} ms</dd></div>@endif
            </dl>
            @can('admin.queue.retry')
                @if($canCancel)
                    <form class="account-form" method="post" action="{{ route('admin.queues.cancel', $row->correlation) }}">
                        @csrf
                        <x-ui.field name="reason" label="Uzasadnienie anulowania" required minlength="8" maxlength="500" />
                        <x-ui.button type="submit" secondary>Anuluj próbę kontrolną</x-ui.button>
                    </form>
                @endif
            @endcan
        </section>
        <section class="panel">
            <h2>Przebieg</h2>
            <ul class="admin-rows">
                @foreach($events as $event)
                    <li><strong>{{ \App\Modules\System\QueueHistory::STATES[$event->state] }}</strong>
                        <span>{{ $date($event->occurred_at) }} · {{ \App\Modules\System\QueueHistory::RESULTS[$event->result] }}</span></li>
                @endforeach
            </ul>
            {{ $events->links('components.ui.pagination') }}
        </section>
    </div>
</x-layouts.admin>
