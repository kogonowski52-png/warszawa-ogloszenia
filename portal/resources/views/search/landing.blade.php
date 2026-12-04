@php
    $adContext = ['category' => $category?->slug, 'location' => $location?->slug];
@endphp
<x-layouts.public :title="$title" :canonical="$canonical" :description="$description" :noindex="!$indexable">
    <div class="wrap page">
        <nav class="crumbs" aria-label="Ścieżka nawigacji">
            <a href="{{ rtrim(route('home'),'/') }}/">Strona główna</a><span aria-hidden="true">/</span>
            <a href="{{ route($category ? 'categories' : 'catalog.locations') }}">{{ $category ? 'Kategorie' : 'Lokalizacje' }}</a>
            @foreach($path as $node)
                @unless($loop->last)<span aria-hidden="true">/</span><a href="{{ route($category ? 'catalog.category' : 'catalog.location',$node->slug) }}">{{ $node->name }}</a>@endunless
            @endforeach
            <span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
        </nav>
        <section class="catalog-hero">
            <div class="catalog-hero-copy">
                <div class="catalog-hero-icon"><x-ui.icon :name="$category?->icon ?? 'pin'" :size="28" /></div>
                <h1>{{ $title }}</h1><p>{{ $category?->description ?: $description }}</p>
                <x-ui.button :href="route('search',$filter)">Przejrzyj oferty <x-ui.icon name="arrow" :size="17" /></x-ui.button>
            </div>
            @if($category?->image_key)<img alt="" width="144" height="144" src="{{ route('catalog.image',$category->slug) }}">@endif
        </section>
        @if($category)<x-ui.ad-slot placement="catalog-category-top" :context="$adContext" />@endif
        @if($children->isNotEmpty())
            <section class="section"><h2>{{ $category ? 'Podkategorie' : 'Powiązane obszary' }}</h2>
                <div class="catalog-pills">
                    @foreach($children as $child)
                        <a href="{{ $category && $location ? route('catalog.combination',[$child->slug,$location->slug]) : route($category ? 'catalog.category' : 'catalog.location',$child->slug) }}">{{ $child->name }}</a>
                    @endforeach
                </div>
            </section>
        @endif
        @if($criteria->definitions || $location)
            <details class="panel catalog-landing-filters"><summary>Filtruj ogłoszenia</summary>
                <x-market.filters :filter="$filter" :criteria="$criteria" :radii="$radii" />
            </details>
        @endif
        @include('monetization.sponsored-listings',['placements'=>$sponsored])
        <div class="ad-home-pair">
        <section class="section"><h2>Najnowsze oferty</h2>
            @if($latest->isEmpty())
                <x-ui.empty title="Tutaj pojawią się ogłoszenia" description="Przejrzyj powiązane obszary lub opublikuj pierwszą ofertę." :href="route('listings.start')" action="Dodaj ogłoszenie" />
            @else
                <div class="listing-grid">@foreach($latest as $listing)<x-market.card :listing="$listing" :highlights="$criteria->definitions" :promotion="$highlighted->get($listing->id)" />@endforeach</div>
            @endif
        </section>
        @if($category)<x-ui.ad-slot placement="catalog-category-side" :context="$adContext" />@endif
        </div>
        @if($popular->isNotEmpty())
            <section class="section"><h2>Popularne oferty</h2><div class="listing-grid">@foreach($popular as $listing)<x-market.card :listing="$listing" :highlights="$criteria->definitions" :promotion="$highlighted->get($listing->id)" />@endforeach</div></section>
        @endif
        @if($relatedCategories->isNotEmpty())
            <section class="section"><h2>{{ $category ? 'Powiązane kategorie' : 'Kategorie w tej lokalizacji' }}</h2>
                <div class="catalog-pills">@foreach($relatedCategories as $item)<a href="{{ $location ? route('catalog.combination',[$item->slug,$location->slug]) : route('catalog.category',$item->slug) }}">{{ $item->name }}</a>@endforeach</div>
            </section>
        @endif
        @if($category && ($sections['locations'] ?? true))
            <section class="section"><h2>Popularne lokalizacje</h2>
                <div class="catalog-pills">@foreach($places as $item)<a href="{{ route('catalog.combination',[$category->slug,$item->slug]) }}">{{ $item->name }}</a>@endforeach</div>
            </section>
        @endif
        @if(($category?->ad_policy ?? 'allowed') === 'allowed')
            <x-ui.ad-slot :placement="$category ? 'catalog-category' : 'catalog-location'" :context="$adContext" />
        @endif
    </div>
    @php
        $list = [['@type'=>'ListItem','position'=>1,'name'=>'Strona główna','item'=>rtrim(route('home'),'/').'/']];
        foreach(array_slice($path,0,-1) as $node) {
            $list[] = ['@type'=>'ListItem','position'=>count($list)+1,'name'=>$node->name,'item'=>route($category ? 'catalog.category':'catalog.location',$node->slug)];
        }
        $list[] = ['@type'=>'ListItem','position'=>count($list)+1,'name'=>$title,'item'=>$canonical];
        $schema = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$list];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema,JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
</x-layouts.public>
