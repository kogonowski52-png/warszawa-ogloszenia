@props(['categories', 'locations', 'filter' => []])
<form role="search" class="search-bar" action="{{ route('search') }}" method="GET">
    <label><x-ui.icon name="search" /><span class="sr-only">Szukana fraza</span>
        <input type="search" name="q" minlength="3" maxlength="80" placeholder="Czego szukasz?" value="{{ $filter['q'] ?? '' }}">
    </label>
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
            <option value="">Warszawa i okolice</option>
            @foreach($locations as $location)
                <option value="{{ $location->slug }}" @selected(($filter['lokalizacja'] ?? '') === $location->slug)>{{ $location->name }}</option>
            @endforeach
        </select>
    </label>
    <x-ui.button type="submit">Szukaj <x-ui.icon name="arrow" :size="17" /></x-ui.button>
</form>
