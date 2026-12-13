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
            <h2>Najnowsze zadania</h2>
            <ul class="admin-rows">
                @forelse($queued as $row)
                    <li>{{ $row->queue }} · Próby {{ $row->attempts }} · {{ $row->reserved_at ? 'Zarezerwowane' : 'Oczekujące' }} · Od {{ \Illuminate\Support\Carbon::createFromTimestamp($row->available_at, 'Europe/Warsaw')->format('d.m.Y H:i:s') }}</li>
                @empty
                    <li>Kolejka jest pusta.</li>
                @endforelse
            </ul>
        </section>
    </div>
    <section class="panel">
        <h2>Nieudane zadania</h2>
        <ul class="admin-rows">
            @forelse($failures as $row)
                <li><span>{{ $row->probe ? 'Zadanie kontrolne' : $row->queue }} · {{ $local($row->failed_at) }}</span>
                    @can('admin.queue.retry')
                        @if($row->probe)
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
