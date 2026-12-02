<x-layouts.public title="Szukaj ogłoszeń">
    <div class="wrap page">
        <x-ui.breadcrumb label="Szukaj ogłoszeń" />
        <h1>Ogłoszenia z Warszawy i okolic</h1>
        @if($errors->any())
            <x-ui.notice type="alert">
                <p><strong>Sprawdź kryteria wyszukiwania</strong></p>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </x-ui.notice>
        @endif
        <x-market.search-form :categories="$categories" :locations="$locations" :filter="$filter" />
        <div class="search-layout">
            <aside class="panel desktop-filters" aria-labelledby="filter-title">
                <h2 id="filter-title"><x-ui.icon name="sliders" /> Filtry</h2>
                <x-market.filters :filter="$filter" />
            </aside>
            <section aria-labelledby="result-title" class="results">
                <div class="section-head">
                    <h2 id="result-title">Wyniki wyszukiwania</h2>
                    <x-ui.dialog label="Filtry" id="filter-dialog">
                        <x-market.filters :filter="$filter" />
                    </x-ui.dialog>
                </div>
                @if($listings->isEmpty())
                    <x-ui.empty title="Brak pasujących ofert" description="Zmień lokalizację, kategorię lub zakres ceny." :href="route('search')" action="Wyczyść kryteria" />
                @else
                    <div class="listing-grid">@foreach($listings as $listing)<x-market.card :listing="$listing" />@endforeach</div>
                    {{ $listings->links('components.ui.pagination') }}
                @endif
            </section>
        </div>
        <x-ui.ad-slot placement="listing-search" />
    </div>
</x-layouts.public>
