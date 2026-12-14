<x-layouts.admin title="Kolejka i CRON">
    @php($local = static fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i:s') : 'Brak pomiaru')
    <dl class="stats">
        <div><dt>Oczekujące</dt><dd>{{ $waiting }}</dd></div>
        <div><dt>Zarezerwowane przez worker</dt><dd>{{ $running }}</dd></div>
        <div><dt>Nieudane</dt><dd>{{ $failed }}</dd></div>
    </dl>
    <div class="admin-workspace-grid">
        <section class="panel">
            <h2>Harmonogram</h2>
            <p>Ostatni poprawny CRON · {{ $local($lastSuccess) }}.</p>
            <p>Ostatnie zakończone zadanie kontrolne · {{ $local($lastProbe) }}.</p>
            <ul class="admin-rows">
                @forelse($runs as $run)
                    <li>{{ $local($run->started_at) }} · {{ ['running' => 'W toku', 'success' => 'Zakończony', 'failed' => 'Przerwany lub nieudany'][$run->status] }} · PHP {{ $run->php_version }}
                        @if($run->finished_at) · {{ \Illuminate\Support\Carbon::parse($run->started_at)->diffInSeconds(\Illuminate\Support\Carbon::parse($run->finished_at)) }} s @endif
                    </li>
                @empty
                    <li>Brak zapisanych przebiegów.</li>
                @endforelse
            </ul>
            {{ $runs->links('components.ui.pagination') }}
        </section>
        <section class="panel">
            <h2>Aktywność z 7 dni</h2>
            <dl class="stats">
                @foreach(\App\Modules\System\QueueHistory::STATES as $value => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $statistics[$value] ?? 0 }}</dd></div>
                @endforeach
            </dl>
        </section>
    </div>
    <section class="panel">
        <h2>Historia zadań</h2>
        <form class="admin-filters" method="get" action="{{ route('admin.queues') }}">
            <label>Status <select name="state"><option value="">Wszystkie</option>
                @foreach(\App\Modules\System\QueueHistory::STATES as $value => $label)
                    <option value="{{ $value }}" @selected(request('state') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Typ zadania <select name="type"><option value="">Wszystkie</option>
                @foreach(\App\Modules\System\QueueHistory::TYPES as $value => $label)
                    @if(!str_starts_with($value, 'finance') || $finance)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endif
                @endforeach
            </select></label>
            <x-ui.field name="correlation" label="Identyfikator korelacji" :value="request('correlation')" maxlength="36" />
            <x-ui.button type="submit" secondary>Filtruj zadania</x-ui.button>
        </form>
        <ul class="admin-rows">
            @forelse($history as $row)
                <li><a href="{{ route('admin.queues.detail', $row->correlation) }}">{{ \App\Modules\System\QueueHistory::TYPES[$row->job_type] }} · {{ $row->correlation }}</a>
                    <span>{{ \App\Modules\System\QueueHistory::STATES[$row->state] }} · Próby {{ $row->attempts }} · {{ $local($row->updated_at) }}</span></li>
            @empty
                <li>Brak zadań spełniających filtry.</li>
            @endforelse
        </ul>
        {{ $history->links('components.ui.pagination') }}
    </section>
    <section class="panel">
        <h2>Nieudane zadania</h2>
        <ul class="admin-rows">
            @forelse($failures as $row)
                <li><span>{{ $row->probe ? 'Zadanie kontrolne' : $row->queue }} · {{ $local($row->failed_at) }}</span>
                    @can('admin.queue.retry')
                        @if($row->probe && !$row->retried)
                            <form method="post" action="{{ route('admin.queues.probe', $row->uuid) }}">@csrf <x-ui.button type="submit" secondary>Ponów próbę kontrolną</x-ui.button></form>
                        @endif
                    @endcan
                </li>
            @empty
                <li>Brak nieudanych zadań.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.admin>
