<section class="panel results-map company-map" aria-label="{{ $mapName }}" data-map-kind="{{ $mapKind ?? 'company' }}" data-results-map="{{ $mapUrl }}"
        data-map-options="{{ json_encode($mapOptions,JSON_THROW_ON_ERROR) }}" data-map-origin="{{ json_encode($origin,JSON_THROW_ON_ERROR) }}"
        data-map-radius="0" data-map-references="[]">
    <div class="section-head"><div><h2>{{ $mapName }}</h2><p class="meta" data-map-count role="status">Ładowanie mapy…</p></div>
        <button type="button" class="btn secondary" data-map-refresh>Szukaj w tym obszarze</button>
    </div>
    <div class="catalog-map-canvas" data-map-canvas aria-label="{{ $mapName }}"></div>
    <p class="meta" data-map-provider>Położenie może wskazywać punkt referencyjny miejscowości lub dzielnicy.</p>
</section>
