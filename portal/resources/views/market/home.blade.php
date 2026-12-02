<x-layouts.public title="Ogłoszenia z Warszawy" :canonical="rtrim(route('home'), '/').'/'">
    <div class="wrap home">
        <section class="hero" aria-labelledby="home-title">
            <div class="hero-image" aria-hidden="true"></div>
            <div class="hero-copy">
                <p class="hero-location"><x-ui.icon name="pin" :size="17" /> Warszawa i okolice</p>
                <h1 id="home-title">Twoja Warszawa.<br>Lokalne ogłoszenia.</h1>
                <p>Znajdź usługi, rzeczy i miejsca w swojej okolicy.</p>
            </div>
            <x-market.search-form :categories="$categories" :locations="$locations" />
        </section>

        @if($categories->isNotEmpty())
            <nav class="categories-strip" aria-label="Kategoria ogłoszenia">
                @foreach($categories->take(7) as $category)
                    <a href="{{ route('search', ['kategoria' => $category->slug]) }}">
                        <span><x-ui.icon :name="['tools', 'bag', 'grid', 'home', 'bike', 'list', 'search'][$loop->index]" /></span>{{ $category->name }}
                    </a>
                @endforeach
                <a href="{{ route('categories') }}"><span><x-ui.icon name="arrow" /></span>Wszystkie kategorie</a>
            </nav>
        @endif

        <section class="section" aria-labelledby="new-listings">
            <div class="section-head"><h2 id="new-listings">Najnowsze ogłoszenia</h2><a class="text-link" href="{{ route('search') }}">Wszystkie ogłoszenia <x-ui.icon name="arrow" :size="15" /></a></div>
            @if($listings->isEmpty())
                <x-ui.empty title="Czekamy na pierwsze ogłoszenia" description="Opublikowane oferty z Warszawy i okolic pojawią się w tym miejscu." :href="route('categories')" action="Przejrzyj kategorie" />
            @else
                <div class="listing-grid">
                    @foreach($listings as $listing)<x-market.card :listing="$listing" />@endforeach
                </div>
            @endif
        </section>

        <section class="section listing-home-cta">
            <div><h2>Dodaj ogłoszenie</h2><p>Sprzedaj rzecz, wynajmij lokal albo zaoferuj usługę w Warszawie.</p></div>
            <div class="wizard-actions"><x-ui.button :href="route('listings.start')">Przejdź do kreatora</x-ui.button><x-ui.button :href="route('favorites')" secondary>Ulubione</x-ui.button></div>
        </section>
        @foreach($sections as $heading=>$items)
            @if($items->isNotEmpty())
                <section class="section"><h2>{{ $heading }}</h2><div class="listings-grid">@foreach($items as $item)<x-market.card :listing="$item" />@endforeach</div></section>
            @endif
        @endforeach
        <x-ui.ad-slot placement="home" />

        <section class="section location-section" id="lokalizacje" aria-labelledby="places-title">
            <div class="section-head"><h2 id="places-title">Dzielnice i okolice Warszawy</h2></div>
            <div class="location-grid">
                @foreach($locations->whereIn('slug', ['mokotow', 'srodmiescie', 'wola', 'zoliborz']) as $location)
                    <a href="{{ route('search', ['lokalizacja' => $location->slug]) }}"><x-ui.icon name="pin" :size="16" /> {{ $location->name }}</a>
                @endforeach
            </div>
            <details>
                <summary>Wszystkie lokalizacje</summary>
                <div class="location-grid">
                    @foreach($locations->whereNotIn('slug', ['mokotow', 'srodmiescie', 'wola', 'zoliborz']) as $location)
                        <a href="{{ route('search', ['lokalizacja' => $location->slug]) }}"><x-ui.icon name="pin" :size="16" /> {{ $location->name }}</a>
                    @endforeach
                </div>
            </details>
        </section>
    </div>
</x-layouts.public>
