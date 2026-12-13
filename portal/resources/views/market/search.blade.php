@php
    $state = \Illuminate\Support\Arr::except($filter, ['page','widok']);
    $view = $filter['widok'] ?? 'siatka';
    $edition = $searchEdit ? ['edycja'=>$searchEdit->public_id] : [];
    $adContext = ['category'=>$criteria->category?->slug,'location'=>$criteria->location?->slug];
    $map = $view === 'mapa' && config('search.maps.enabled');
    $labels = [
        'q'=>'Fraza','kategoria'=>$criteria->category?->name ?? 'Kategoria','lokalizacja'=>$criteria->location?->name ?? 'Lokalizacja',
        'cena_od'=>'Cena od','cena_do'=>'Cena do','rodzaj'=>'Rodzaj','stan'=>'Stan','kontakt'=>'Kontakt','konto'=>'Typ konta','promien'=>'Promień',
        'rodzaj_ceny'=>'Rodzaj ceny','od_dni'=>'Data dodania','zdjecia'=>'Ze zdjęciami','zweryfikowane'=>'Zweryfikowana firma','aktywnosc'=>'Dostępność',
        'cena_m2_od'=>'Cena za m² od','cena_m2_do'=>'Cena za m² do','lat'=>'Pozycja przybliżona',
    ];
@endphp
<x-layouts.public title="Szukaj ogłoszeń" :canonical="route('search')" :noindex="true">
    <div class="wrap page">
        <x-ui.breadcrumb label="Szukaj ogłoszeń" />
        <h1>Ogłoszenia z {{ $installation->genitiveArea }}</h1>
        @if($errors->any())
            <x-ui.notice type="alert">
                <p><strong>Sprawdź kryteria wyszukiwania</strong></p>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </x-ui.notice>
        @endif
        <x-market.search-form :categories="$categories" :locations="$locations" :filter="$filter+$edition" />
        <div class="catalog-result-actions">
            <a class="text-link" href="{{ route('search.history') }}"><x-ui.icon name="clock" :size="16" /> Historia</a>
            @if($searchEdit && !isset($state['lat']))
                <x-ui.dialog label="Zapisz nowe kryteria" id="edit-search-dialog">
                    <form class="account-form" method="post" action="{{ route('search.saved.update',$searchEdit->public_id) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="criteria" value="{{ json_encode($criteria->persistent(),JSON_THROW_ON_ERROR) }}">
                        <input type="hidden" name="frequency" value="{{ $searchEdit->frequency }}">
                        <x-ui.field name="name" id="edit-search-name" label="Nazwa wyszukiwania" :value="$searchEdit->name" required maxlength="80" />
                        <x-ui.button type="submit">Zapisz zmiany</x-ui.button>
                    </form>
                </x-ui.dialog>
            @elseif(!empty($state) && !isset($state['lat']))
                @auth
                    <x-ui.dialog label="Zapisz wyszukiwanie" id="save-search-dialog">
                        <form class="account-form" method="post" action="{{ route('search.saved.create') }}">
                            @csrf<input type="hidden" name="criteria" value="{{ json_encode($criteria->persistent(),JSON_THROW_ON_ERROR) }}">
                            <x-ui.field name="name" id="saved-search-name" label="Nazwa wyszukiwania" :value="$filter['q'] ?? ($criteria->category?->name ?? '')" required maxlength="80" />
                            <label>Powiadomienia<select name="frequency"><option value="off">Wyłączone</option><option value="daily">Codziennie</option><option value="weekly">Co tydzień</option></select></label>
                            <x-ui.button type="submit">Zapisz</x-ui.button>
                        </form>
                    </x-ui.dialog>
                @else<a class="text-link" href="{{ route('login') }}">Zaloguj się, aby zapisać wyszukiwanie</a>@endauth
            @endif
        </div>
        @unless($map)<x-ui.ad-slot placement="listing-search-top" :context="$adContext" />@endunless
        <div class="search-layout catalog-results">
            <aside class="panel desktop-filters" aria-labelledby="filter-title">
                <h2 id="filter-title"><x-ui.icon name="sliders" /> Filtry</h2>
                <x-market.filters :filter="$filter+$edition" :criteria="$criteria" :radii="$radii" :facets="$facets" />
                @unless($map)<x-ui.ad-slot placement="listing-search-side" :context="$adContext" />@endunless
            </aside>
            <section aria-labelledby="result-title" class="results" data-result-tracking="{{ route('search.track') }}" data-token="{{ csrf_token() }}">
                <div class="section-head catalog-result-heading">
                    <div><h2 id="result-title">Wyniki wyszukiwania</h2><p class="meta">{{ $count > 5000 ? 'Ponad 5 000' : number_format($count,0,',',' ') }} ofert</p></div>
                    <div class="catalog-switches">
                        <nav aria-label="Widok wyników" class="catalog-view-switch">
                            @foreach(['siatka'=>'Siatka','lista'=>'Lista']+(config('search.maps.enabled') ? ['mapa'=>'Mapa'] : []) as $mode=>$text)
                                <a href="{{ route('search', $state+['widok'=>$mode]) }}" @if($mode === $view) aria-current="page" @endif>{{ $text }}</a>
                            @endforeach
                        </nav>
                        <x-ui.dialog label="Filtry" id="filter-dialog">
                            <x-market.filters :filter="$filter+$edition" :criteria="$criteria" :radii="$radii" :facets="$facets" />
                        </x-ui.dialog>
                    </div>
                </div>
                @if($state)
                    <div class="active-criteria" aria-label="Aktywne kryteria">
                        @foreach($state as $key=>$value)
                            @continue(in_array($key,['lon','sortuj'],true))
                            @if($key === 'param')
                                @foreach($criteria->attributes as $field=>$item)
                                    @php $rest = array_diff_key($value,[$field=>true]); @endphp
                                    <a class="criteria-chip" href="{{ route('search',array_replace($state,['param'=>$rest])) }}" aria-label="Usuń filtr {{ $criteria->definitions[$field]['name'] }}">{{ $criteria->definitions[$field]['name'] }} ×</a>
                                @endforeach
                            @else
                                @php
                                    $remove = [$key];
                                    if($key === 'kategoria') $remove = [...$remove,'param','cena_m2_od','cena_m2_do'];
                                    if(in_array($key,['lat','lokalizacja'],true)) $remove = [...$remove,'lat','lon','promien','sortuj'];
                                    $text = in_array($key,['kategoria','lokalizacja','lat','zdjecia','zweryfikowane'],true) ? '' : ' · '.$value;
                                @endphp
                                <a class="criteria-chip" href="{{ route('search',\Illuminate\Support\Arr::except($state,$remove)) }}" aria-label="Usuń filtr {{ $labels[$key] ?? $key }}">{{ ($labels[$key] ?? $key).$text }} ×</a>
                            @endif
                        @endforeach
                        <a class="text-link" href="{{ route('search') }}">Wyczyść wszystkie</a>
                    </div>
                @endif
                @if($facetApproximate && $facets)<p class="meta">Liczebności filtrów szacowane na podstawie próby ofert.</p>@endif
                @if($map)
                    @include('search.map')
                @endif
                @include('monetization.sponsored-listings',['placements'=>$sponsored])
                @if($listings->isEmpty())
                    <x-ui.empty title="Brak pasujących ofert" description="Zmień lokalizację, kategorię lub zakres ceny." :href="route('search')" action="Wyczyść kryteria" />
                    <div class="catalog-empty-links">
                        @php $largerRadius = $criteria->origin ? collect($radii)->first(fn($km) => $km > ($filter['promien'] ?? 0)) : null; @endphp
                        @if($largerRadius)
                            <a class="text-link" href="{{ route('search',array_replace($state+$edition,['promien'=>$largerRadius])) }}">Sprawdź promień {{ $largerRadius }} km</a>
                        @endif
                        @if($alternative)
                            <a class="text-link" href="{{ route('search',array_replace($state+$edition,['q'=>$alternative])) }}">Spróbuj frazy „{{ $alternative }}”</a>
                        @endif
                        <a class="text-link" href="{{ route('categories') }}">Wybierz inną kategorię</a>
                        <a class="text-link" href="{{ route('listings.start') }}">Dodaj ogłoszenie</a>
                    </div>
                @else
                    <div @class(['listing-grid','listing-result-list'=>$view === 'lista' || $map])>
                        @foreach($listings as $listing)
                            <x-market.card :listing="$listing" :highlights="$criteria->definitions" :promotion="$highlighted->get($listing->id)" />
                            @unless($map)
                                @if($loop->iteration === min(3,$listings->count()))<x-ui.ad-slot placement="listing-search-native" :context="$adContext" />@endif
                                @if($loop->iteration === 6 && ! $loop->last)<x-ui.ad-slot placement="listing-search-row" :context="$adContext" />@endif
                            @endunless
                        @endforeach
                    </div>
                    {{ $listings->links('components.ui.pagination') }}
                @endif
            </section>
        </div>
        @unless($map)
            <x-ui.ad-slot placement="listing-search" :context="$adContext" />
        @endunless
    </div>
</x-layouts.public>
