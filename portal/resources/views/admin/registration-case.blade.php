<x-layouts.admin title="Weryfikacja rejestracji">
    <div class="admin-workspace-grid">
        <section class="panel">
            <h2>{{ \App\Modules\Security\AbuseSignals::RULES[$row->signal_kind][0] }}</h2>
            <p>{{ \App\Modules\Security\RegistrationReview::STATES[$row->state] }} · {{ $row->hits }} prób
                · {{ $row->risk === 'elevated' ? 'Ryzyko podwyższone' : 'Do sprawdzenia' }}</p>
            @if($row->account)<p>Konto · <a href="{{ route('admin.users.show', $row->account) }}">{{ $row->account }}</a></p>@endif
            @if($row->hold_until)<p>Wstrzymanie wygasa {{ \Illuminate\Support\Carbon::parse($row->hold_until, 'UTC')->tz(config('portal.display_timezone'))->format('d.m.Y H:i') }}.</p>@endif
            @php($actions = match ($row->state) {
                'open' => ['checking', 'dismissed'],
                'checking' => [...($row->account && !$row->email_verified_at && $row->risk === 'elevated' ? ['held'] : []), 'released', 'dismissed'],
                'held' => ['released'],
                default => [],
            })
            @if($actions)
                <form class="account-form" method="post" action="{{ route('admin.registrations.decide', $row->public_id) }}">
                    @csrf
                    <label>Decyzja <select name="action" required>
                        @foreach($actions as $action)
                            <option value="{{ $action }}">{{ \App\Modules\Security\RegistrationReview::STATES[$action] }}</option>
                        @endforeach
                    </select></label>
                    <x-ui.field name="reason" label="Uzasadnienie na podstawie weryfikacji" minlength="12" maxlength="500" required />
                    <label><input type="checkbox" name="confirm" value="1" required> Potwierdzam decyzję</label>
                    <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
                </form>
            @endif
        </section>
        <section class="panel">
            <h2>Historia decyzji</h2>
            <ul class="admin-rows">
                @forelse($history as $event)
                    <li><strong>{{ \App\Modules\Security\RegistrationReview::STATES[\Illuminate\Support\Str::after($event->operation, 'registration.')] }}</strong>
                        <p>{{ $event->reason }}</p><small>{{ $event->correlation }}</small></li>
                @empty
                    <li>Sprawa oczekuje na ręczną weryfikację.</li>
                @endforelse
            </ul>
            {{ $history->links('components.ui.pagination') }}
        </section>
    </div>
</x-layouts.admin>
