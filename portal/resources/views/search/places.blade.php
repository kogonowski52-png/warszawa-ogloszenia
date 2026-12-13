<x-layouts.public :title="$installation->area" :canonical="route('catalog.locations')">
    <div class="wrap page">
        <x-ui.breadcrumb label="Lokalizacje" />
        <h1>{{ $installation->area }}</h1>
        <p class="meta">Przeglądaj oferty według dzielnicy lub miejscowości.</p>
        <form class="panel location-lookup" action="{{ route('search') }}" method="get" data-search-autocomplete="{{ route('search.suggest') }}" data-scope="location">
            <label for="market-query">Wyszukaj lokalizację</label><input id="market-query" name="q" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="market-suggestions" aria-autocomplete="list" maxlength="60">
            <div class="catalog-suggest" data-suggestions hidden><div role="listbox" id="market-suggestions" aria-label="Podpowiedzi lokalizacji"></div><p role="status" data-suggest-status></p></div>
            <x-ui.button type="submit">Szukaj</x-ui.button>
        </form>
        @foreach($places as $group=>$locations)
            <section class="section"><h2>{{ $group }}</h2><div class="catalog-pills">
                @foreach($locations as $place)<a href="{{ route('catalog.location',$place->slug) }}">{{ $place->name }}</a>@endforeach
            </div></section>
        @endforeach
    </div>
</x-layouts.public>
