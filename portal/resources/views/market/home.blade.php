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
                    <a href="{{ route('catalog.category',$category->slug) }}">
                        <span><x-ui.icon :name="['tools', 'bag', 'grid', 'home', 'bike', 'list', 'search'][$loop->index]" /></span>{{ $category->name }}
                    </a>
                @endforeach
                <a href="{{ route('categories') }}"><span><x-ui.icon name="arrow" /></span>Wszystkie kategorie</a>
            </nav>
        @endif

        @include('monetization.sponsored-listings',['placements'=>$sponsored])
        <div class="ad-home-pair">
        <section class="section" aria-labelledby="new-listings">
            <div class="section-head"><h2 id="new-listings">Najnowsze ogłoszenia</h2><a class="text-link" href="{{ route('search') }}">Wszystkie ogłoszenia <x-ui.icon name="arrow" :size="15" /></a></div>
            @if($listings->isEmpty())
                <x-ui.empty title="Czekamy na pierwsze ogłoszenia" description="Opublikowane oferty z Warszawy i okolic pojawią się w tym miejscu." :href="route('categories')" action="Przejrzyj kategorie" />
            @else
                <div class="listing-grid">
                    @foreach($listings as $listing)<x-market.card :listing="$listing" :promotion="$highlighted->get($listing->id)" />@endforeach
                </div>
            @endif
        </section>

        <x-ui.ad-slot placement="home-side" />
        </div>
        <x-ui.ad-slot placement="home" />
        <x-ui.ad-slot placement="home-mobile" />
        <section class="section listing-home-cta">
            <div><h2>Dodaj ogłoszenie</h2><p>Sprzedaj rzecz, wynajmij lokal albo zaoferuj usługę w Warszawie.</p></div>
            <div class="wizard-actions"><x-ui.button :href="route('listings.start')">Przejdź do kreatora</x-ui.button><x-ui.button :href="route('favorites')" secondary>Ulubione</x-ui.button></div>
        </section>
        @foreach($sections as $heading=>$items)
            @if($items->isNotEmpty())
                <section class="section"><h2>{{ $heading }}</h2><div class="listings-grid">@foreach($items as $item)<x-market.card :listing="$item" :promotion="$highlighted->get($item->id)" />@endforeach</div></section>
            @endif
        @endforeach
        @include('monetization.sponsored-companies',['placements'=>$sponsoredCompanies])
        <x-ui.ad-slot placement="home-between" />

        <section class="section location-section" id="lokalizacje" aria-labelledby="places-title">
            <div class="section-head"><h2 id="places-title">Dzielnice i okolice Warszawy</h2></div>
            <div class="location-grid">
                @foreach($locations->whereIn('slug', ['mokotow', 'srodmiescie', 'wola', 'zoliborz']) as $location)
                    <a href="{{ route('catalog.location',$location->slug) }}"><x-ui.icon name="pin" :size="16" /> {{ $location->name }}</a>
                @endforeach
            </div>
            <details>
                <summary>Wszystkie lokalizacje</summary>
                <div class="location-grid">
                    @foreach($locations->whereNotIn('slug', ['mokotow', 'srodmiescie', 'wola', 'zoliborz'])->take(18) as $location)
                        <a href="{{ route('catalog.location',$location->slug) }}"><x-ui.icon name="pin" :size="16" /> {{ $location->name }}</a>
                    @endforeach
                </div>
            </details>
        </section>
        <x-ui.ad-slot placement="home-local" />
        <section class="jobs-home-section" aria-labelledby="home-jobs">
            <div class="jobs-section-head"><div><h2 id="home-jobs">Zlecenia z Warszawy i okolic</h2><p class="meta">Znajdź wykonawcę albo odpowiedz klientowi na jego zlecenie.</p></div>
                <div class="jobs-actions"><x-ui.button :href="route('jobs.start')">Dodaj zlecenie</x-ui.button><x-ui.button secondary :href="route('jobs.index')">Znajdź zlecenia</x-ui.button></div>
            </div>
            @if($jobs->isNotEmpty())
                <div class="jobs-grid" aria-label="Najnowsze zlecenia">@foreach($jobs as $item)@include('jobs.card')@endforeach</div>
                <div class="jobs-field-grid">
                    <div><h3>Popularne specjalizacje</h3><nav class="jobs-quick" aria-label="Popularne specjalizacje">
                        @foreach($jobTopics['specialties'] as $node)<a href="{{ route('jobs.landing',$node->slug) }}">{{ $node->name }}</a>@endforeach
                    </nav></div>
                    <div><h3>Gdzie są zlecenia</h3><nav class="jobs-quick" aria-label="Miejsca aktywnych zleceń">
                        <a href="{{ route('jobs.landing','warszawa') }}">Warszawa</a>
                        @foreach($jobTopics['places']->where('slug','<>','warszawa') as $node)<a href="{{ route('jobs.landing',$node->slug) }}">{{ $node->name }}</a>@endforeach
                    </nav></div>
                </div>
            @else
                <div class="panel jobs-content"><h3>Dodaj pierwsze zlecenie</h3><p>Opisz zakres prac i wskaż termin. Po publikacji firmy będą mogły przesłać swoje oferty.</p></div>
            @endif
            <div class="jobs-field-grid" aria-label="Jak działa giełda">
                <div class="panel jobs-content"><h3>Dla klientów</h3><p>Opisz potrzebną usługę, porównaj kosztorysy i ustal warunki z wybraną firmą.</p></div>
                <div class="panel jobs-content"><h3>Dla wykonawców</h3><p>Przeglądaj dopasowania i składaj oferty pod nazwą swojej firmy.</p><a class="text-link" href="{{ route('business.index') }}">Otwórz panel firmy</a></div>
            </div>
        </section>
    </div>
</x-layouts.public>
