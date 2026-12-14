<x-layouts.account title="Statystyki ogłoszenia" :focus-mode="request()->routeIs('guest.*')">
    <section class="panel account-panel">
        <h2>{{ $listing->working()['title'] ?? 'Nowe ogłoszenie' }}</h2>
        <dl class="stats listing-stat-metrics">
            @foreach(['views'=>'Wyświetlenia','visitors'=>'Przybliżone unikalne odsłony','favorites'=>'Dodania do ulubionych','reveals'=>'Wyświetlenia telefonu','calls'=>'Kliknięcia połączenia','shares'=>'Udostępnienia'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $total->$key ?? 0 }}</dd></div>
            @endforeach
        </dl>
        <p class="meta">Dane z ostatnich 365 dni. Częste powtórzenia i rozpoznane boty pomijamy. Kliknięcie kontaktu nie oznacza sprzedaży.</p>
    </section>
    <section class="panel account-panel">
        <h2>Wyświetlenia · ostatnie 30 dni</h2>
        @if($rows->isEmpty())
            <p class="meta">Brak zarejestrowanych wyświetleń.</p>
        @else
            <ul class="stat-chart" aria-label="Wykres wyświetleń">
                @for($offset = 0; $offset < 30; $offset++)
                    @php($day = now()->subDays($offset)->toDateString())
                    @php($score = $rows[$day]->views ?? 0)
                    <li><time datetime="{{ $day }}">{{ substr($day,8,2) }}.{{ substr($day,5,2) }}</time><meter min="0" max="{{ $peak }}" value="{{ $score }}" aria-label="Wyświetlenia {{ $day }}">{{ $score }}</meter><span>{{ $score }}</span></li>
                @endfor
            </ul>
        @endif
    </section>
</x-layouts.account>
