<details class="premium-more">
    <summary><span>{{ $block['heading'] ?? 'Więcej z '.$installation->genitiveArea }}</span><x-ui.icon name="chevron" :size="18" /></summary>
    @php($remaining = in_array('recommendations', $appearance['sections'], true) ? $listings->skip((int) $appearance['listing_limit'] - $sponsored->count()) : $listings)
    @if($remaining->isNotEmpty())
        <section>
            <header class="premium-section-head"><h2>Najnowsze ogłoszenia</h2><a class="text-link" href="{{ route('search') }}">Wszystkie ogłoszenia</a></header>
            <div class="listing-grid">@foreach($remaining as $listing)<x-market.card :listing="$listing" :promotion="$highlighted->get($listing->id)" />@endforeach</div>
        </section>
    @endif
    @foreach($sections as $heading=>$items)
        @if($items->isNotEmpty())
            <section><h2>{{ $heading }}</h2><div class="listing-grid">@foreach($items as $item)<x-market.card :listing="$item" :promotion="$highlighted->get($item->id)" />@endforeach</div></section>
        @endif
    @endforeach
    @if($recentCompanies->isNotEmpty())
        <section><h2>Najnowsze firmy</h2><div class="premium-places-links">
            @foreach($recentCompanies as $company)<a href="{{ \App\Modules\Companies\CompanyData::url($company) }}">{{ $company->name }} <x-ui.icon name="arrow" :size="16" /></a>@endforeach
        </div></section>
    @endif
    <section><h2>{{ $installation->id === 'warszawa' ? 'Miejscowości podwarszawskie' : 'Miejscowości w okolicy' }}</h2><div class="premium-places-links">
        @foreach($locations->whereIn('kind',['town','village'])->take(12) as $place)<a href="{{ route('catalog.location',$place->slug) }}">{{ $place->name }} <x-ui.icon name="arrow" :size="16" /></a>@endforeach
        <a href="{{ route('catalog.locations') }}">Wszystkie lokalizacje <x-ui.icon name="arrow" :size="16" /></a>
    </div></section>
    @if($jobTopics['specialties']->isNotEmpty())
        <section><h2>Popularne specjalizacje</h2><div class="premium-places-links">
            @foreach($jobTopics['specialties'] as $node)<a href="{{ route('jobs.landing',$node->slug) }}">{{ $node->name }} <x-ui.icon name="arrow" :size="16" /></a>@endforeach
        </div></section>
    @endif
    <div class="wizard-actions">
        <x-ui.button :href="route('listings.start')">Dodaj ogłoszenie</x-ui.button>
        <x-ui.button :href="route('jobs.start')" secondary>Dodaj zlecenie</x-ui.button>
        <x-ui.button :href="route('business.index')" secondary>Otwórz panel firmy</x-ui.button>
    </div>
</details>
