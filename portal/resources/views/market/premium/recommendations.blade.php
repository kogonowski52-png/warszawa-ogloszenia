<div @class(['premium-recommendations','has-marketing'=> ! ($separateBanner ?? false) && ($appearance['marketing'] || config('portal.features.advertising'))])>
    <section aria-labelledby="featured-offers">
        <header class="premium-section-head">
            <h2 id="featured-offers"><x-ui.icon name="crown" /> {{ $block['heading'] ?? ($sponsored->isNotEmpty() ? 'Polecane ogłoszenia' : 'Najnowsze ogłoszenia') }}</h2>
            <a class="text-link" href="{{ route('search') }}">Zobacz wszystkie ogłoszenia <x-ui.icon name="arrow" :size="16" /></a>
        </header>
        @if($sponsored->isNotEmpty() || $listings->isNotEmpty())
            <div class="listing-grid premium-home-cards">
                @foreach($sponsored as $placement)
                    @php($listing = $placement['item'])
                    <x-market.card :listing="$listing" :promotion="$placement['promo']" :highlights="app(\App\Modules\Listings\CategoryRules::class)->definitions($listing->category_id)" />
                @endforeach
                @foreach($listings->take((int) $appearance['listing_limit'] - $sponsored->count()) as $listing)
                    <x-market.card :listing="$listing" :promotion="$highlighted->get($listing->id)" :highlights="app(\App\Modules\Listings\CategoryRules::class)->definitions($listing->category_id)" />
                @endforeach
            </div>
        @else
            <x-ui.empty title="Czekamy na pierwsze ogłoszenia" :description="'Opublikowane oferty z '.$installation->genitiveArea.' pojawią się w tym miejscu.'" :href="route('listings.start')" action="Dodaj ogłoszenie" />
        @endif
    </section>
    @unless($separateBanner ?? false) @include('market.premium.marketing') @endunless
</div>
