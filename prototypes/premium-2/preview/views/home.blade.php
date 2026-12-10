<x-layouts.public title="Ogłoszenia z Warszawy" :noindex="true">
    @php
        $hero = [
            'a' => ['Oferty od sąsiadów i lokalnych firm', "Warszawa po\u{00A0}sąsiedzku.", 'Znajdź mieszkanie, fachowca albo coś wyjątkowego kilka ulic dalej.'],
            'b' => ['Ogłoszenia z Warszawy i okolic', 'Dobra okazja jest blisko.', 'Kupuj, sprzedawaj i odkrywaj to, co jest pod ręką.'],
            'c' => ['Warszawa i okolice', 'Dobry fachowiec jest bliżej, niż myślisz.', 'Poznaj lokalne firmy, zobacz ich realizacje i wybierz, z kim chcesz współpracować.'],
        ][$premiumVariant];
        $featured = ['nieruchomosci'=>'home', 'motoryzacja'=>'car', 'uslugi'=>'tools', 'budownictwo-i-remonty'=>'bolt',
            'dom-i-ogrod'=>'leaf', 'praca'=>'briefcase'];
        $popular = ['Mieszkanie na Mokotowie' => ['kategoria'=>'nieruchomosci', 'lokalizacja'=>'mokotow'],
            'Elektryk' => ['kategoria'=>'elektrycy'], 'Samochody' => ['kategoria'=>'motoryzacja'], 'Meble' => ['q'=>'meble']];
    @endphp
    <div class="p-shell p-home">
        <x-ui.form-feedback />
        <section class="p-hero" aria-labelledby="p-title">
            <div class="p-hero-copy">
                <p class="p-kicker"><x-ui.icon name="pin" :size="17" /> {{ $hero[0] }}</p>
                <h1 id="p-title">{{ $hero[1] }}</h1>
                <p class="p-hero-summary">{{ $hero[2] }}</p>
                @if($premiumVariant === 'c')
                    <div class="p-hero-actions"><a class="p-button" href="{{ route('companies.index') }}">Znajdź firmę <x-ui.icon name="arrow" /></a><a class="p-button p-outline" href="{{ route('jobs.start') }}">Dodaj zlecenie</a></div>
                @endif
            </div>
            <div class="p-hero-visual">
                <img class="p-hero-photo" src="{{ asset('design/hero-'.$premiumVariant.'.webp') }}" srcset="{{ asset('design/hero-'.$premiumVariant.'-small.webp') }} 600w, {{ asset('design/hero-'.$premiumVariant.'.webp') }} 1180w"
                    sizes="(max-width: 700px) 100vw, 58vw" alt="{{ $premiumVariant === 'c' ? 'Zespół lokalnej pracowni przy wspólnym stole' : 'Warszawa z Pałacem Kultury i Nauki' }}" width="1180" height="780" fetchpriority="high">
                @if($premiumVariant === 'b')
                    <a class="p-hero-popover" href="{{ route('search', ['kategoria'=>'nieruchomosci']) }}">
                        <img src="{{ asset('design/nearby.webp') }}" width="62" height="55" alt="">
                        <span><strong>Nieruchomości</strong><small>Sprawdź mieszkania w okolicy</small></span><x-ui.icon name="arrow" />
                    </a>
                @endif
            </div>
            <div class="p-hero-search">
                <x-market.search-form :categories="$categories" :locations="$locations" />
                <nav aria-label="Popularne wyszukiwania" class="p-popular">
                    <span>Popularne</span>
                    @foreach($popular as $label => $criteria)<a href="{{ route('search', $criteria) }}">{{ $label }}</a>@endforeach
                </nav>
            </div>
        </section>

        <section class="p-section p-categories" aria-labelledby="p-category-title">
            <header class="p-section-head">
                <h2 id="p-category-title">{{ $premiumVariant === 'b' ? 'Czego szukasz?' : 'Popularne kategorie' }}</h2>
                <a class="p-text-link" href="{{ route('categories') }}">Wszystkie kategorie <x-ui.icon name="arrow" :size="18" /></a>
            </header>
            <div class="p-category-grid">
                @foreach($featured as $slug => $icon)
                    @php($category = $categories->firstWhere('slug', $slug))
                    @if($category)
                        <a class="p-category p-category-{{ $slug }}" href="{{ route('search', ['kategoria'=>$slug]) }}">
                            <span class="p-category-icon"><x-ui.icon :name="$icon" :size="25" /></span>
                            <span><strong>{{ $category->name }}</strong>@if($counts->get($slug))<small>{{ $counts->get($slug) }} w katalogu</small>@endif</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>

        @if($premiumVariant === 'c')
            @include('premium::companies')
            @include('premium::jobs')
        @endif

        @if($sponsored->isNotEmpty())
            <section class="p-section" aria-labelledby="p-promoted-title">
                <header class="p-section-head"><h2 id="p-promoted-title">Promowane ogłoszenia</h2><a class="p-text-link" href="{{ route('search') }}">Przeglądaj ogłoszenia <x-ui.icon name="arrow" :size="18" /></a></header>
                <div class="listing-grid p-home-grid">
                    @foreach($sponsored as $placement)<x-market.card :listing="$placement['item']" :promotion="$placement['promo']" :eager="$loop->index < 4" />@endforeach
                </div>
            </section>
        @endif
        @if($latest->isNotEmpty())
            <section class="p-section" aria-labelledby="p-latest-title">
                <header class="p-section-head"><h2 id="p-latest-title">Najnowsze ogłoszenia</h2><a class="p-text-link" href="{{ route('search') }}">Zobacz wszystkie <x-ui.icon name="arrow" :size="18" /></a></header>
                <div class="listing-grid p-home-grid">
                    @foreach($latest as $item)<x-market.card :listing="$item" />@endforeach
                </div>
            </section>
        @endif
        <x-ui.ad-slot placement="home-side" />
        <x-ui.ad-slot placement="home" />
        <x-ui.ad-slot placement="home-mobile" />

        @if($premiumVariant !== 'c')
            @include('premium::companies')
            @include('premium::jobs')
        @endif
        @include('monetization.sponsored-companies',['placements'=>$sponsoredCompanies])
        <x-ui.ad-slot placement="home-between" />

        <section class="p-section p-local" aria-labelledby="p-place-title">
            <header class="p-section-head"><h2 id="p-place-title">Warszawa dzielnica po dzielnicy</h2><a class="p-text-link" href="{{ route('catalog.locations') }}">Wszystkie lokalizacje <x-ui.icon name="arrow" :size="18" /></a></header>
            <div class="p-local-columns">
                <div><h3>Dzielnice Warszawy</h3><div class="p-place-links">
                    @foreach($locations->where('kind', 'district')->take(8) as $place)<a href="{{ route('search', ['lokalizacja'=>$place->slug]) }}">{{ $place->name }} <x-ui.icon name="arrow" :size="15" /></a>@endforeach
                </div></div>
                <div><h3>Pod Warszawą</h3><div class="p-place-links">
                    @foreach($locations->whereIn('kind', ['town', 'village'])->take(8) as $place)<a href="{{ route('search', ['lokalizacja'=>$place->slug]) }}">{{ $place->name }} <x-ui.icon name="arrow" :size="15" /></a>@endforeach
                </div></div>
            </div>
        </section>
        <x-ui.ad-slot placement="home-local" />
        <section class="p-section p-grow" aria-labelledby="p-grow-title">
            <div><x-ui.icon name="briefcase" :size="25" /><h2 id="p-grow-title">Daj się znaleźć w Warszawie</h2><p>Załóż wizytówkę firmy i pokaż klientom swoje usługi oraz realizacje.</p><a class="p-button" href="{{ route('business.index') }}">Panel firmy <x-ui.icon name="arrow" :size="18" /></a></div>
            <div><x-ui.icon name="tag" :size="25" /><h2>Zareklamuj się lokalnie</h2><p>Wybierz miejsca i formaty reklamy dopasowane do Twojej oferty.</p><a class="p-button p-outline" href="{{ route('ads.offer') }}">Oferta reklamowa <x-ui.icon name="arrow" :size="18" /></a></div>
        </section>
    </div>
</x-layouts.public>
