<x-layouts.admin title="Podejrzane rejestracje">
    <section class="panel">
        <form class="admin-filters" method="get" action="{{ route('admin.registrations.index') }}">
            <label>Status <select name="state"><option value="">Wszystkie</option>
                @foreach(\App\Modules\Security\RegistrationReview::STATES as $value => $label)
                    <option value="{{ $value }}" @selected(request('state') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Ryzyko <select name="risk">
                <option value="">Dowolne</option><option value="review" @selected(request('risk') === 'review')>Do sprawdzenia</option>
                <option value="elevated" @selected(request('risk') === 'elevated')>Podwyższone</option>
            </select></label>
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        <ul class="admin-rows">
            @forelse($rows as $row)
                <li><a href="{{ route('admin.registrations.show', $row->public_id) }}">{{ \App\Modules\Security\AbuseSignals::RULES[$row->signal_kind][0] }}</a>
                    <span>{{ \App\Modules\Security\RegistrationReview::STATES[$row->state] }} · {{ $row->hits }} prób
                        · {{ $row->risk === 'elevated' ? 'Ryzyko podwyższone' : 'Do sprawdzenia' }}</span></li>
            @empty
                <li>Brak spraw spełniających filtry.</li>
            @endforelse
        </ul>
        {{ $rows->links('components.ui.pagination') }}
    </section>
</x-layouts.admin>
