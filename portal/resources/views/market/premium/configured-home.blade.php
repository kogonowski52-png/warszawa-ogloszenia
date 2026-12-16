@php
    $configured = array_filter($appearance['homepage'], fn (array $row): bool => (bool) ($row['enabled'] ?? false));
    if ($sponsored->isNotEmpty() && ! isset($configured['recommendations'])) $configured['recommendations'] = [];
    if ($companyPromos->isNotEmpty() && ! isset($configured['companies']) && ! isset($configured['local-business'])) $configured['companies'] = [];
    if (isset($configured['local-business'])) unset($configured['companies'], $configured['local-companies'], $configured['jobs']);
    if (isset($configured['companies'], $configured['local-companies'])) unset($configured['local-companies']);
    $separateBanner = isset($configured['banner']);
@endphp
@foreach($configured as $key => $block)
    @if($key === 'hero')
        @include('market.premium.hero', ['standaloneSearch' => true])
        @continue
    @endif
    <div class="wrap premium-configured-block">
        @switch($key)
            @case('search')
                @unless(isset($configured['hero']))<h1>{{ $appearance['brand_name'] }}</h1>@endunless
                <x-market.search-form :$categories :$locations />
                @break
            @case('categories')
            @case('districts')
            @case('recommendations')
            @case('local-business')
            @case('more')
            @case('benefits')
                @include('market.premium.'.$key)
                @break
            @case('companies')
                @include('market.premium.local-business', ['companies' => $companies->take(max((int) ($block['limit'] ?? 4), $companyPromos->count())), 'jobs' => collect()])
                @break
            @case('local-companies')
                @include('market.premium.local-business', ['companies' => $recentCompanies->take((int) ($block['limit'] ?? 4)), 'companyPromos' => collect(), 'jobs' => collect()])
                @break
            @case('jobs')
                @include('market.premium.local-business', ['companies' => collect()])
                @break
            @case('banner')
                @include('market.premium.marketing')
                @break
            @case('advertisers')
                <section class="panel">
                    <h2>{{ $block['heading'] ?? $appearance['marketing_title'] }}</h2>
                    <x-ui.button :href="route('ads.offer')">{{ $appearance['marketing_action'] }}</x-ui.button>
                </section>
                @break
            @default
                @if(isset(\App\Modules\Cms\CmsHome::SECTIONS[$key])) @include('cms.home-block') @endif
                @isset($blocks[$key])
                    <section>
                        <header class="premium-section-head">
                            <h2>{{ $block['heading'] ?? \App\Modules\Core\HomepageSections::LISTINGS[$key][0] }}</h2>
                            <a class="text-link" href="{{ route('search', array_filter(['kategoria' => $block['category'] ?? \App\Modules\Core\HomepageSections::LISTINGS[$key][1], 'lokalizacja' => $block['location'] ?? null])) }}">Zobacz oferty</a>
                        </header>
                        @if($blocks[$key]->isEmpty())<x-ui.empty title="Brak ofert w tej sekcji" description="Pasujące ogłoszenia pojawią się po publikacji." />
                        @else
                            <div @class(['listing-grid', 'premium-configured-list' => ($block['layout'] ?? '') === 'list'])>
                                @foreach($blocks[$key] as $listing)<x-market.card :listing="$listing" :promotion="$highlighted->get($listing->id)" />@endforeach
                            </div>
                        @endif
                    </section>
                @endisset
        @endswitch
    </div>
@endforeach
@unless(isset($configured['recommendations']) || $separateBanner)
    <div class="wrap"><x-ui.ad-slot placement="home-side" /></div>
@endunless
