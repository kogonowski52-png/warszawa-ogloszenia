<x-layouts.public title="Kategorie" :canonical="route('categories')">
    <div class="wrap page">
        <x-ui.breadcrumb label="Kategorie" />
        <h1>Kategorie ogłoszeń</h1>
        <form class="panel location-lookup" action="{{ route('search') }}" method="get" data-search-autocomplete="{{ route('search.suggest') }}" data-scope="category">
            <label for="market-query">Znajdź kategorię</label><input id="market-query" name="q" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="market-suggestions" aria-autocomplete="list" maxlength="60">
            <div class="catalog-suggest" data-suggestions hidden><div role="listbox" id="market-suggestions" aria-label="Podpowiedzi kategorii"></div><p role="status" data-suggest-status></p></div>
            <x-ui.button type="submit">Szukaj</x-ui.button>
        </form>
        <div class="taxonomy catalog-taxonomy">
            @foreach($categories as $category)
                <section class="panel">
                    <div class="taxonomy-icon"><x-ui.icon :name="$category->icon" :size="23" /></div>
                    <h2><a href="{{ route('catalog.category',$category->slug) }}">{{ $category->name }}</a></h2>
                    <ul>@foreach($groups->get($category->id,collect())->take(6) as $child)<li><a href="{{ route('catalog.category',$child->slug) }}">{{ $child->name }}</a></li>@endforeach</ul>
                    <a class="text-link" href="{{ route('catalog.category',$category->slug) }}">Przejrzyj ogłoszenia <x-ui.icon name="arrow" :size="15" /></a>
                </section>
            @endforeach
        </div>
        <x-ui.ad-slot placement="listing-categories" />
    </div>
</x-layouts.public>
