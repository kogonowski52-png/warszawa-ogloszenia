<x-layouts.admin title="Centrum komunikacji">
    @include('admin.communications.links')
    <section class="panel account-panel"><h2>Aktywność z ostatnich 30 dni</h2>
        <div class="message-metrics"><div><strong>{{ $opened->threads }}</strong> Rozpoczęte rozmowy</div><div><strong>{{ $messages }}</strong> Wysłane wiadomości</div>
            <div><strong>{{ $opened->threads ? round(100*$opened->replies/$opened->threads).'%' : '—' }}</strong> Rozmowy z odpowiedzią</div>
            <div><strong>{{ $opened->seconds !== null ? round($opened->seconds/60).' min' : '—' }}</strong> Średni czas pierwszej odpowiedzi</div>
            <div><strong>{{ $notices }}</strong> Powiadomienia wewnętrzne</div><div><strong>{{ $spam }}</strong> Zgłoszenia spamu</div>
            <div><strong>{{ $reports }}</strong> Otwarte zgłoszenia</div></div>
    </section>
    <section class="panel account-panel"><h2>Monitorowanie kolejki</h2>
        <div class="message-metrics"><div><strong>{{ $queue['ready'] }}</strong> Gotowe zadania</div><div><strong>{{ $queue['due'] }}</strong> Powiadomienia do wysyłki</div>
            <div><strong>{{ $queue['failed'] }}</strong> Nieudane zadania w 30 dni</div><div><strong>{{ $counts['sent'] ?? 0 }}</strong> Przyjęte przez SMTP</div>
            <div><strong>{{ $counts['uncertain'] ?? 0 }}</strong> Niepewny wynik SMTP</div><div><strong>{{ $counts['failed'] ?? 0 }}</strong> Trwale nieudane wysyłki</div></div>
        <h3>Ostatnie wysyłki</h3>
        @forelse($deliveries as $item)<div class="notice-row"><strong>Wysyłka {{ $item->id }}</strong>
            <p>{{ ['queued'=>'W kolejce','sending'=>'W toku','sent'=>'Przyjęta przez SMTP','uncertain'=>'Niepewny wynik','failed'=>'Nieudana','skipped'=>'Pominięta'][$item->state] }} · próby {{ $item->attempts }}</p>
            <time class="meta">{{ \App\Modules\Messaging\MessageViews::time($item->updated_at) }}</time></div>
        @empty<p class="meta">Poczta komunikatora nie ma jeszcze wysyłek.</p>@endforelse
        <x-ui.pagination :paginator="$deliveries" />
    </section>
</x-layouts.admin>
