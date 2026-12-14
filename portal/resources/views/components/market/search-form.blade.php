@props(['categories', 'locations', 'filter' => []])
<form role="search" class="search-bar catalog-search" action="{{ route('search') }}" method="GET" data-search-autocomplete="{{ route('search.suggest') }}" data-search-track="{{ route('search.track') }}" data-token="{{ csrf_token() }}">
    @if(isset($filter['edycja']))<input type="hidden" name="edycja" value="{{ $filter['edycja'] }}">@endif
    <div class="catalog-search-query">
        <label><x-ui.icon name="search" /><span class="sr-only">Szukana fraza</span>
            <input id="market-query" type="search" name="q" minlength="3" maxlength="80" placeholder="Czego szukasz?" value="{{ $filter['q'] ?? '' }}"
                autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="market-suggestions" aria-expanded="false">
        </label>
        <div class="catalog-suggest" data-suggestions hidden><div id="market-suggestions" role="listbox" aria-label="Podpowiedzi"></div>
            <p class="meta" role="status" data-suggest-status></p>
        </div>
    </div>
    <label><x-ui.icon name="grid" /><span class="sr-only">Kategoria</span>
        <select name="kategoria">
            <option value="">Wszystkie kategorie</option>
            @foreach($categories as $category)
                <option value="{{ $category->slug }}" @selected(($filter['kategoria'] ?? '') === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <label><x-ui.icon name="pin" /><span class="sr-only">Lokalizacja</span>
        <select name="lokalizacja">
            <option value="">{{ $installation->area }}</option>
            @foreach($locations as $location)
                <option value="{{ $location->slug }}" @selected(($filter['lokalizacja'] ?? '') === $location->slug)>{{ $location->name }}</option>
            @endforeach
        </select>
    </label>
    <x-ui.button type="submit">Szukaj <x-ui.icon name="arrow" :size="17" /></x-ui.button>
</form>
