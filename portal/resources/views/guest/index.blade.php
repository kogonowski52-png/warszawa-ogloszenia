<x-layouts.account title="Moje publikacje bez konta" focus-mode>
    @if($owner)
        <section class="panel account-panel">
            <header class="jobs-section-head">
                <h2>Moje ogłoszenia</h2>
                <form method="post" action="{{ route('guest.end') }}">@csrf <x-ui.button secondary type="submit">Zakończ dostęp</x-ui.button></form>
            </header>
            @forelse($listings as $listing)
                <p><a class="text-link" href="{{ route('guest.listing.panel', $listing->public_id) }}">{{ $listing->working()['title'] ?: 'Szkic ogłoszenia' }}</a>
                    <span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$listing->status] }}</span></p>
            @empty
                <p>Brak potwierdzonych ogłoszeń.</p>
            @endforelse
            {{ $listings->links() }}
        </section>
    @else
        <section class="panel account-panel">
            <h2>Moje ogłoszenia bez konta</h2>
            <p>Uzyskaj dostęp do swoich ogłoszeń i zleceń. Wyślemy jednorazowy link na zweryfikowany adres.</p>
            <form class="account-form" method="post" action="{{ route('guest.recover') }}" data-account-form>
                @csrf
                <x-ui.field name="email" label="Adres e-mail" type="email" autocomplete="email" required maxlength="254" />
                <div hidden><label>Strona internetowa <input name="website" tabindex="-1" autocomplete="off"></label></div>
                <x-ui.button type="submit">Wyślij link do publikacji</x-ui.button>
            </form>
        </section>
    @endif
    @if(count($resume))
        <section class="panel account-panel">
            <h2>Szkice na tym urządzeniu</h2>
            @foreach($resume as $draft)
                @if($draft['kind'] === 'listing')
                    <p><a class="text-link" href="{{ route('guest.listing.panel', $draft['id']) }}">Wróć do szkicu ogłoszenia</a></p>
                @endif
            @endforeach
        </section>
    @endif
    <div class="wizard-actions">
        <x-ui.button :href="route('listings.start')">Dodaj ogłoszenie</x-ui.button>
        <x-ui.button :href="route('jobs.start')" secondary>Dodaj zlecenie</x-ui.button>
        <a class="text-link" href="{{ route('support.index') }}">Pomoc i prawa dotyczące danych</a>
    </div>
</x-layouts.account>
