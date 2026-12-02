@props(['filter' => []])
<form class="filter-form" action="{{ route('search') }}" method="GET">
    @foreach(['q', 'kategoria', 'lokalizacja'] as $name)
        @if(isset($filter[$name]))<input type="hidden" name="{{ $name }}" value="{{ $filter[$name] }}">@endif
    @endforeach
    <label>Cena od (PLN)<input type="number" name="cena_od" min="0" max="10000000" value="{{ $filter['cena_od'] ?? '' }}"></label>
    <label>Cena do (PLN)<input type="number" name="cena_do" min="0" max="10000000" value="{{ $filter['cena_do'] ?? '' }}"></label>
    <label>Sortowanie
        <select name="sortuj">
            <option value="najnowsze">Od najnowszych</option>
            <option value="cena" @selected(($filter['sortuj'] ?? '') === 'cena')>Od najniższej ceny</option>
        </select>
    </label>
    <x-ui.button type="submit">Zastosuj filtry</x-ui.button>
    <a href="{{ route('search') }}">Wyczyść filtry</a>
</form>
