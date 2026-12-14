<x-layouts.public title="Reklama w portalu" :canonical="route('ads.offer')" :description="'Zobacz lokalne powierzchnie reklamowe, formaty i modele emisji w '.$installation->name.'.'">
    <div class="wrap page ads-page">
        <x-ui.breadcrumb label="Reklama w portalu" />
        <section class="ads-hero">
            <div class="ads-hero-copy">
                <p class="ads-kicker">Oferta reklamowa</p>
                <h1>Reklama w {{ $installation->name }}</h1>
                <p>Dotrzyj do osób szukających usług w {{ $installation->cityLocative }}. Wybierz powierzchnię, kategorię lub dzielnicę, a wyniki sprawdzisz w panelu kampanii.</p>
                <div class="wizard-actions">
                    <x-ui.button :href="auth()->check() ? route('ads.index') : route('register')">Utwórz kampanię</x-ui.button>
                    @if(config('portal.contact_email'))<a class="ads-hero-link" href="mailto:{{ config('portal.contact_email') }}">Zapytaj o reklamę</a>@endif
                </div>
            </div>
        </section>

        <section>
            <div class="section-head"><h2>Modele emisji</h2>@unless($sales)<span class="ad-label">Sprzedaż obecnie wyłączona</span>@endunless</div>
            <div class="ads-grid">
                <article class="panel ads-tile"><x-ui.icon name="clock" /><h3>Czas emisji</h3><p>Zarezerwuj wybraną powierzchnię na określony okres. Możesz wybrać rotację albo wyłączność, jeśli pozwala na to oferta.</p></article>
                <article class="panel ads-tile"><x-ui.icon name="grid" /><h3>Pakiet wyświetleń</h3><p>Opłać liczbę kwalifikowanych wyświetleń. Panel pokazuje wykorzystanie dostępnego limitu.</p></article>
                <article class="panel ads-tile"><x-ui.icon name="sliders" /><h3>Budżet CPM</h3><p>Ustal budżet z góry. Koszt kwalifikowanych wyświetleń pomniejsza dostępny budżet według stawki produktu.</p></article>
            </div>
            @if($sales && $products->isNotEmpty())
                <div class="ads-grid">
                    @foreach($products as $product)
                        <article class="panel ads-tile"><h3>{{ $product->name }}</h3><p>{{ $product->description }}</p>
                            <strong>{{ \App\Modules\Finance\Finance::zl((int)$product->gross) }}</strong>
                            @include('ads.bundle-benefits', ['benefits' => \App\Modules\Finance\Finance::decode($product->delivery)])
                            <p class="meta">Cena lub budżet minimalny w obowiązującym wariancie. Szczegóły w podsumowaniu kampanii.</p></article>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <h2>Gdzie pojawi się reklama</h2>
            <div class="ads-grid">
                @foreach($placements->groupBy('surface') as $group)
                    <article class="panel ads-tile">
                        <h3>{{ $group->first()->label }}</h3>
                        <ul>@foreach($group->skip(1) as $placement)<li>{{ $placement->label }}</li>@endforeach</ul>
                        <p class="meta">{{ implode(' · ', $group->flatMap(fn ($row) => \App\Modules\Finance\Finance::decode($row->formats))->unique()->map(fn ($code) => $formats->firstWhere('code', $code)?->label)->filter()->all()) }}</p>
                    </article>
                @endforeach
            </div>
        </section>
        <section>
            <h2>Rozmiary kreacji</h2>
            <div class="ads-grid">@foreach($formats as $format)
                <article class="panel ads-tile ads-format-sample"><span class="ad-label">Przykład formatu</span><h3>{{ $format->label }}</h3>
                    <span>{{ number_format($format->max_bytes / 1000, 0, ',', ' ') }} kB po kompresji</span></article>
            @endforeach</div>
        </section>

        <section class="panel ads-section">
            <h2>Jak wykorzystać reklamę</h2>
            <div class="ads-grid">
                <div><h3>Usługi w dzielnicy</h3><p>Wybierz Mokotów albo inną lokalizację, żeby pokazać ofertę osobom przeglądającym jej ogłoszenia.</p>
                    <a class="text-link" href="{{ route('catalog.location','mokotow') }}">Zobacz stronę Mokotowa</a></div>
                <div><h3>Oferta w wyszukiwarce</h3><p>Wskaż kategorię i dodaj kartę natywną oznaczoną jako reklama. Użytkownik może przejść do strony wykonawcy.</p>
                    <a class="text-link" href="{{ route('search',['kategoria'=>'ogrodzenia']) }}">Zobacz wyniki wyszukiwania</a></div>
                <div><h3>Promocja lokalna</h3><p>Baner może pojawić się pod pierwszym zestawem ofert lub obok sekcji lokalnych. Wybierz format dla komputera, tabletu albo telefonu.</p>
                    <a class="text-link" href="{{ route('home') }}#new-listings">Zobacz miejsce na stronie głównej</a></div>
            </div>
            <p class="meta">Zasięg historyczny portalu nie jest jeszcze publikowany. Wyniki opłaconej kampanii pojawią się w jej raporcie po zebraniu zdarzeń.</p>
        </section>

        <section class="panel ads-section">
            <h2>Najczęstsze pytania o zakup i emisję</h2>
            <details class="ads-details"><summary>Kiedy reklama się pojawi?</summary><p>Emisja wymaga zatwierdzonej wersji materiału, aktywnego terminu i potwierdzonego zamówienia płatnej kampanii.</p></details>
            <details class="ads-details"><summary>Jak wyznaczana jest cena?</summary><p>Podsumowanie kampanii pokaże aktualną wersję ceny, uwzględniając wybrane miejsce, kontekst, urządzenie i okres.</p></details>
            <details class="ads-details"><summary>Co obejmuje moderacja?</summary><p>Sprawdzamy materiał, jego treść, docelową stronę HTTPS i tożsamość prezentowanego reklamodawcy. Zmiana kreacji wymaga akceptacji wersji.</p></details>
            <details class="ads-details"><summary>Jak mierzone są wyświetlenia?</summary><p>Kwalifikowane wyświetlenie statycznej reklamy wymaga co najmniej 50% widoczności przez jedną sekundę oraz pozytywnej kontroli ruchu i limitu.</p></details>
        </section>

        <section class="panel ads-privacy" id="prywatnosc">
            <h2>Informacje o reklamach i prywatności</h2>
            <p><a href="{{ route('privacy.center') }}">Zarządzaj zgodami w centrum prywatności</a></p>
            <p>Reklamy oznaczamy i wskazujemy reklamodawcę oraz podmiot finansujący, gdy są różne. Dobór wykorzystuje stronę, kategorię, lokalizację i urządzenie. Pomiar widoczności wykorzystuje dzienny skrót sesji, który usuwamy po okresie retencji.</p>
            <form method="post" action="{{ route('ads.privacy') }}" class="wizard-actions">@csrf
                <input type="hidden" name="opt_out" value="{{ $optOut ? 0 : 1 }}">
                <x-ui.button type="submit" secondary>{{ $optOut ? 'Zezwól na pomiar w tej sesji' : 'Wyłącz pomiar w tej sesji' }}</x-ui.button>
            </form>
            <x-ui.form-feedback />
        </section>
    </div>
</x-layouts.public>
