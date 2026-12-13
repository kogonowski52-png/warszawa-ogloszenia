<div @class(['premium-recommendations','has-marketing'=>$appearance['marketing'] || config('portal.features.advertising')])>
    <section aria-labelledby="featured-offers">
        <header class="premium-section-head">
            <h2 id="featured-offers"><x-ui.icon name="crown" /> {{ $sponsored->isNotEmpty() ? 'Polecane ogłoszenia' : 'Najnowsze ogłoszenia' }}</h2>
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
    <x-ui.ad-slot placement="home-side">
        @if($appearance['marketing'])
            <aside class="premium-marketing" aria-labelledby="promote-title">
                <img src="{{ asset($installation->id === 'warszawa' ? 'assets/premium/marketing.webp' : 'assets/ostroleka/river-small.webp') }}" width="480" height="370" alt="" loading="lazy">
                <div>
                    <h2 id="promote-title">{{ $appearance['marketing_title'] }}</h2>
                    <ul>
                        @foreach(['Większa widoczność','Nowi klienci z Twojej okolicy','Wyróżnienie w wynikach','Elastyczne pakiety reklamowe'] as $benefit)
                            <li><x-ui.icon name="check" :size="15" /> {{ $benefit }}</li>
                        @endforeach
                    </ul>
                    <a class="btn premium-gold" href="{{ route('ads.offer') }}">{{ $appearance['marketing_action'] }} <x-ui.icon name="arrow" :size="17" /></a>
                </div>
            </aside>
        @endif
    </x-ui.ad-slot>
</div>
