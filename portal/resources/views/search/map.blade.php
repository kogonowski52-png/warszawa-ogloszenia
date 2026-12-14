@php
    $initial = $criteria->origin ?? $installation->center();
    $mapFilters = \Illuminate\Support\Arr::except($filter,['page','widok']);
    $referencePoints = $locations->filter(fn($point) => $point->reference_latitude !== null)->take(32)->map(fn($point) => [
        'name'=>$point->name,'lat'=>(float) $point->reference_latitude,'lon'=>(float) $point->reference_longitude
    ])->values();
@endphp
<section class="panel results-map" aria-labelledby="map-results-title" data-results-map="{{ route('search.map',$mapFilters) }}"
    data-map-options="{{ json_encode($mapOptions,JSON_THROW_ON_ERROR) }}" data-map-origin="{{ json_encode($initial,JSON_THROW_ON_ERROR) }}"
    data-map-radius="{{ $criteria->values['promien'] ?? 0 }}" data-map-references="{{ json_encode($referencePoints,JSON_THROW_ON_ERROR) }}">
    <div class="section-head"><div><h3 id="map-results-title">Oferty w obszarze</h3><p class="meta" data-map-count role="status">Ładowanie mapy…</p></div>
        <button type="button" class="btn secondary" data-map-refresh>Szukaj w tym obszarze</button>
    </div>
    <div class="catalog-map-canvas" data-map-canvas aria-label="Mapa poglądowa ofert"></div>
    <p class="meta" data-map-provider>Znaczniki pokazują punkty referencyjne miejscowości i dzielnic.</p>
    <a class="text-link" href="{{ route('search',$mapFilters+['widok'=>'lista']) }}">Przejdź do listy</a>
</section>
