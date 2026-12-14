<x-layouts.admin :title="$row->subject">
    <p><a class="text-link" href="{{ route('admin.support.index') }}">Wszystkie zgłoszenia pomocy</a></p>
    <div class="admin-workspace-grid">
        <section class="panel">
            @include('support.posts')
            <form method="post" class="account-form" action="{{ route('admin.support.reply', $row->public_id) }}" enctype="multipart/form-data">
                @csrf
                <label>Rodzaj wpisu <select name="kind">
                    @unless($row->state === 'closed')<option value="reply">Odpowiedź dla zgłaszającego</option>@endunless
                    <option value="note">Notatka wewnętrzna</option>
                </select></label>
                <x-ui.field name="body" label="Treść wpisu" type="textarea" rows="5" required maxlength="5000" />
                @include('support.image')
                <x-ui.button type="submit">Zapisz wpis</x-ui.button>
            </form>
        </section>
        <section class="panel">
            <h2>Opracowanie sprawy</h2>
            <p>Utworzono {{ \Illuminate\Support\Carbon::parse($row->created_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</p>
            @if($row->related_type)
                <p class="admin-break">{{ \App\Modules\Support\Tickets::REFERENCES[$row->related_type] }} · {{ $row->related_key }}</p>
            @endif
            @if($assignee)<p>Opiekun · {{ $assignee->name }}</p>@endif
            <form method="post" class="account-form" action="{{ route('admin.support.update', $row->public_id) }}">
                @csrf
                <label>Status <select name="state">
                    @foreach([$row->state, ...\App\Modules\Support\Tickets::STAFF_TRANSITIONS[$row->state]] as $value)
                        <option value="{{ $value }}" @selected($row->state === $value)>{{ \App\Modules\Support\Tickets::STATES[$value] }}</option>
                    @endforeach
                </select></label>
                <label>Priorytet <select name="priority">
                    @foreach(\App\Modules\Support\Tickets::PRIORITIES as $value => $label)
                        <option value="{{ $value }}" @selected($row->priority === $value)>{{ $label }}</option>
                    @endforeach
                </select></label>
                <x-ui.field name="assignee" label="Identyfikator opiekuna (ULID)" :value="$assignee?->public_id ?? ''" maxlength="26" />
                <x-ui.field name="due" label="Termin" type="datetime-local" :value="$row->due_at ? \Illuminate\Support\Carbon::parse($row->due_at, 'UTC')->tz(config('portal.display_timezone'))->format('Y-m-d\TH:i') : ''" />
                <x-ui.field name="reason" label="Uzasadnienie zmiany" required minlength="8" maxlength="500" />
                <x-ui.button type="submit">Zapisz status</x-ui.button>
            </form>
            <h2>Historia zmian</h2>
            <ul class="admin-rows">
                @foreach($history as $event)
                    <li><strong>{{ \App\Modules\Support\Tickets::STATES[$event->state] }}</strong>
                        <span>{{ ['created' => 'Utworzenie', 'verified' => 'Potwierdzenie adresu', 'changed' => 'Zmiana opracowania',
                            'note' => 'Notatka', 'reply' => 'Odpowiedź', 'state' => 'Zmiana statusu', 'close' => 'Zamknięcie', 'reopen' => 'Wznowienie'][$event->operation] }}
                            · {{ $event->operator ?? 'Gość lub system' }} · {{ \Illuminate\Support\Carbon::parse($event->occurred_at, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}</span></li>
                @endforeach
            </ul>
            {{ $history->links('components.ui.pagination') }}
        </section>
    </div>
</x-layouts.admin>
