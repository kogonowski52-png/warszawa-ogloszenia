<x-layouts.admin :title="$row->title ?? $label">
    <div class="admin-actions">
        <x-ui.button :href="$destination">Otwórz sprawę w module</x-ui.button>
        <x-ui.button :href="route('admin.operations', ['source' => $source])" secondary>Wróć do kolejki</x-ui.button>
    </div>
    <div class="admin-workspace-grid">
        <form class="panel account-form" method="post" action="{{ route('admin.operations.update', [$source, $key]) }}">
            @csrf
            <h2>Opracowanie sprawy</h2>
            <p class="admin-break">Identyfikator {{ $key }}. Rozstrzygnięcie i powiadomienia obsługuje moduł źródłowy.</p>
            <label>Etap <select name="stage">
                @foreach(\App\Modules\Administration\OperationsController::STAGES as $value => $title)
                    <option value="{{ $value }}" @selected(old('stage', $row->stage ?? 'open') === $value)>{{ $title }}</option>
                @endforeach
            </select></label>
            <label>Priorytet <select name="priority">
                @foreach(\App\Modules\Administration\OperationsController::PRIORITIES as $value => $title)
                    <option value="{{ $value }}" @selected(old('priority', $row->priority ?? 'normal') === $value)>{{ $title }}</option>
                @endforeach
            </select></label>
            <x-ui.field name="assignee" label="Identyfikator operatora (ULID)" :value="$row->assignee_public" maxlength="26" />
            @if($row->assignee)<p>Obecny operator · {{ $row->assignee }}</p>@endif
            <x-ui.field name="due" label="Termin (czas polski)" type="datetime-local" :value="$row->due_at ? \Illuminate\Support\Carbon::parse($row->due_at, 'UTC')->timezone('Europe/Warsaw')->format('Y-m-d\TH:i') : ''" />
            <x-ui.field name="note" type="textarea" label="Notatka wewnętrzna" maxlength="500" rows="3" hint="Wpisz uzasadnienie operacyjne. Pomiń dane kontaktowe i dane dostępowe." />
            <x-ui.button type="submit">Zapisz opracowanie</x-ui.button>
        </form>
        <section class="panel">
            <h2>Historia opracowania</h2>
            <ul class="admin-rows">
                @forelse($events as $event)
                    @php($changes = json_decode($event->fields, true))
                    <li><span>{{ $event->operator ?? 'Nieaktywne konto' }} · {{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}</span>
                        <strong>{{ \App\Modules\Administration\OperationsController::STAGES[$changes['stage'] ?? 'open'] }} · {{ \App\Modules\Administration\OperationsController::PRIORITIES[$changes['priority'] ?? 'normal'] }}</strong>
                        @if($event->reason)<p>{{ $event->reason }}</p>@endif
                    </li>
                @empty
                    <li>Brak zmian w opracowaniu sprawy.</li>
                @endforelse
            </ul>
            {{ $events->links('components.ui.pagination') }}
        </section>
    </div>
</x-layouts.admin>
