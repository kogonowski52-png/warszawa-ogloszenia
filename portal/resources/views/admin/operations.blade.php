<x-layouts.admin title="Centrum operacyjne">
    <div class="admin-actions" aria-label="Stan operacyjny">
        @can('admin.queue')<x-ui.button :href="route('admin.queues')" secondary>Kolejka i CRON</x-ui.button>@endcan
        @can('admin.settings')<x-ui.button :href="route('admin.diagnostics')" secondary>Diagnostyka hostingu</x-ui.button>@endcan
        @can('messages.moderate')<x-ui.button :href="route('admin.guests.reports')" secondary>Zgłoszone rozmowy gości</x-ui.button>@endcan
        @can('communications.monitor')<x-ui.button :href="route('admin.communications.index')" secondary>Stan wysyłek i komunikacji</x-ui.button>@endcan
    </div>
    @if($sources)
        <form class="panel admin-filters" method="get" action="{{ route('admin.operations') }}">
            <label>Kolejka
                <select name="source">
                    @foreach($sources as $key => [$title])<option value="{{ $key }}" @selected($source === $key)>{{ $title }}</option>@endforeach
                </select>
            </label>
            <label class="operation-checkbox"><input type="checkbox" name="mine" value="1" @checked($mine)> Moje sprawy</label>
            <x-ui.button type="submit" secondary>Pokaż sprawy</x-ui.button>
        </form>
        <section class="panel">
            <h2>{{ $sources[$source][0] }}</h2>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Sprawy w tej kolejce">
                <table class="users-table">
                    <thead><tr><th scope="col">Sprawa</th><th scope="col">Etap</th><th scope="col">Priorytet</th><th scope="col">Operator</th><th scope="col">Termin</th></tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <th scope="row"><a class="text-link" href="{{ route('admin.operations.show', [$source, $row->public_id]) }}">{{ $source === 'registration-risk' ? \App\Modules\Security\AbuseSignals::RULES[$row->title][0] : ($row->title ?? $row->public_id) }}</a></th>
                                <td>{{ match ($source) {
                                    'support' => \App\Modules\Support\Tickets::STATES[$row->domain_state],
                                    'registration-risk' => \App\Modules\Security\RegistrationReview::STATES[$row->domain_state],
                                    default => \App\Modules\Administration\OperationsController::STAGES[$row->stage ?? 'open'],
                                } }}</td>
                                <td>{{ \App\Modules\Administration\OperationsController::PRIORITIES[$row->priority ?? 'normal'] }}</td>
                                <td>{{ $row->assignee ?? 'Nieprzypisana' }}</td>
                                <td>{{ $row->due_at ? \Illuminate\Support\Carbon::parse($row->due_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Brak otwartych spraw w tej kolejce.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rows->links('components.ui.pagination') }}
        </section>
    @else
        <p class="panel">Twoja rola nie ma dostępu do indywidualnych spraw.</p>
    @endif
</x-layouts.admin>
