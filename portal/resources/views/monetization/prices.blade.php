<x-layouts.public title="Cennik ogłoszeń, promocji i abonamentów" :canonical="rtrim(route('monetization.prices'), '/').'/'"
    :noindex="request()->query() !== []" :description="'Ceny publikacji, promocji, pakietów i abonamentów w '.$installation->name.'.'">
    <div class="wrap page mon-prices">
        <x-ui.breadcrumb label="Cennik" />
        <section class="mon-hero">
            <div><h1>Cennik {{ $installation->name }}</h1><p>Sprawdź koszt publikacji, dobierz zasięg promocji lub wybierz pakiet dla swojej firmy.</p></div>
            @auth
                <div class="finance-actions"><x-ui.button :href="route('finance.cart')" secondary>Koszyk</x-ui.button><x-ui.button :href="route('monetization.wallet')" secondary>Moje pakiety</x-ui.button></div>
            @else
                <x-ui.button :href="route('listings.start')">Dodaj ogłoszenie</x-ui.button>
            @endauth
        </section>
        <x-ui.form-feedback />
        @if(in_array($mode, ['SANDBOX','AUTOMATED_TEST'], true))<p><span class="finance-mode">Środowisko testowe</span></p>@endif
        <nav class="mon-tabs" aria-label="Sekcje cennika">
            @foreach($groups as $slug=>[$label,$kinds])
                <a href="{{ route('monetization.prices',['sekcja'=>$slug]) }}" @if($section === $slug) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @switch($section)
        @case('publikacja')
            <div class="mon-columns">
                <article class="panel finance-card">
                    <x-ui.icon name="user" /><h2>Ogłoszenia prywatne</h2>
                    <p class="meta">Kreator pokazuje bezpłatny limit, okres publikacji i ewentualną opłatę dla wybranej kategorii.</p>
                    <a class="text-link" href="{{ route('listings.start') }}">Sprawdź w kreatorze</a>
                </article>
                <article class="panel finance-card">
                    <x-ui.icon name="briefcase" /><h2>Ogłoszenia firmowe</h2>
                    <p class="meta">Limit i zakres zależą od kategorii oraz uprawnień firmy. Dostępne jednostki zużywamy przy publikacji.</p>
                    <a class="text-link" href="{{ route('business.index') }}">Sprawdź panel firmy</a>
                </article>
            </div>
            @if($paidCategories->isNotEmpty())
                <p class="panel finance-form mon-paid-categories"><strong>Kategorie z opłatą</strong> · {{ $paidCategories->implode(', ') }}</p>
            @endif
            @break
        @case('abonamenty')
            <section class="mon-plan-grid" aria-label="Porównanie abonamentów">
                @foreach($tiers as $tier)
                    @php
                        $rules = \App\Modules\Finance\Finance::decode($tier->rules);
                    @endphp
                    <article @class(['panel','finance-card','mon-plan','mon-plan-featured'=>$tier->code === 'business'])>
                        <h2>{{ $tier->label }}</h2>
                        @if($tier->code === 'free')<p class="finance-price">0 zł</p>@else<p class="meta">Okresy i ceny poniżej</p>@endif
                        <dl class="mon-facts"><div><dt>Usługi</dt><dd>{{ $rules['services'] }}</dd></div><div><dt>Realizacje</dt><dd>{{ $rules['portfolio'] }}</dd></div>
                            <div><dt>Zdjęcia w galerii</dt><dd>{{ $rules['gallery'] }}</dd></div><div><dt>Członkowie zespołu</dt><dd>{{ $rules['members'] }}</dd></div>
                            <div><dt>Statystyki firmy</dt><dd>{{ $rules['analytics'] ? 'Dostępne' : 'Podstawowe' }}</dd></div>
                        </dl>
                    </article>
                @endforeach
            </section>
            <p class="meta">Opłacasz z góry pełny okres. Kolejny okres kupujesz osobno. Portal nie wykonuje automatycznych obciążeń.</p>
            @break
        @case('promowanie')
            <p class="meta">Promocje mają własne miejsca i oznaczenia. Rozpoczynają się po spełnieniu zasad publikacji i kwalifikacji do emisji.</p>
            @break
        @case('pakiety')
            <p class="meta">Pula ogłoszeń jest rozliczana w jednostkach. Zestawy mogą też zawierać dodatkowe zdjęcia, promocje i dostęp firmowy.</p>
            @break
        @case('firmy')
            <p class="meta">Zwiększ widoczność firmy w katalogu, specjalizacji lub okolicy. Oceny i status weryfikacji wynikają z historii firmy.</p>
            @break
        @case('zlecenia')
            <p class="meta">Wykorzystaj kredyty do odpowiedzi na zlecenia lub dostępu do kontaktów udostępnionych przez zleceniodawcę.</p>
            @break
        @endswitch

        <section class="section" aria-labelledby="mon-products">
            <div class="section-head"><h2 id="mon-products">{{ $groups[$section][0] }}</h2></div>
            @if(!$available)<p class="panel finance-form" role="status">Zakupy są chwilowo niedostępne.</p>@endif
            <div class="finance-grid">
                @forelse($products as $product)
                    @include('monetization.product')
                @empty
                    <p class="panel finance-form">Brak aktualnie dostępnych ofert w tej sekcji.</p>
                @endforelse
            </div>
            <x-ui.pagination :paginator="$products" />
        </section>
        <section class="section mon-faq" aria-labelledby="mon-faq">
            <h2 id="mon-faq">Pytania o zakupy</h2>
            <details class="panel"><summary>Kiedy wykorzystam jednostkę publikacji?</summary><p>Jednostkę rozliczamy przy publikacji. Ogłoszenie wymagające moderacji przechodzi ten sam proces również po zakupie.</p></details>
            <details class="panel"><summary>Co stanie się po zakończeniu abonamentu?</summary><p>Firma wróci do aktualnie dostępnego pakietu. Zachowujemy jej dane i treść. Nowe operacje podlegają bieżącym limitom.</p></details>
            <details class="panel"><summary>Czy mogę przedłużyć promocję albo poprosić o zwrot?</summary><p>Możesz zamówić kolejny okres. Kolizję rozliczamy przez harmonogram. W historii zamówienia złożysz reklamację lub wniosek o zwrot.</p></details>
            <details class="panel"><summary>Gdzie zobaczę fakturę i zużycie pakietu?</summary><p>Fakturę udostępniamy w zakupach. Saldo jednostek i wyniki promocji znajdziesz w sekcji Moje pakiety.</p></details>
        </section>
    </div>
</x-layouts.public>
