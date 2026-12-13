@php($hero = $installation->id === 'ostroleka' ? 'assets/ostroleka/river' : 'assets/premium/'.($appearance['hero'] === 'city' ? 'city' : 'panorama'))
@php($heroMedia = $appearance['hero_media'] ?? null)
<section class="premium-hero" aria-labelledby="home-title">
    <picture class="premium-hero-photo">
        <source media="(max-width: 700px)" srcset="{{ \App\Modules\Core\Appearance::mediaUrl($heroMedia, 760) ?? asset($hero.'-small.webp') }}">
        @if($heroMedia === null && $hero === 'assets/premium/panorama')<source media="(max-width: 1540px)" srcset="{{ asset('assets/premium/panorama-mid.webp') }}">@endif
        <img src="{{ \App\Modules\Core\Appearance::mediaUrl($heroMedia, 1600) ?? asset($hero.'.webp') }}" width="1920" height="640" fetchpriority="high" alt="">
    </picture>
    <div class="wrap premium-hero-layout">
        <div class="premium-hero-main">
            <p class="premium-eyebrow">Lokalny portal premium</p>
            <h1 id="home-title">{{ $appearance['heading'] }}<br>w <em>{{ $appearance['accent'] }}</em>.</h1>
            <p class="premium-hero-intro">{{ $appearance['intro'] }}</p>
            @unless($standaloneSearch ?? false)<x-market.search-form :categories="$categories" :locations="$locations" />@endunless
            @if($appearance['popular'])
                <nav aria-label="Popularne wyszukiwania" class="premium-queries">
                    <strong>Popularne wyszukiwania</strong>
                    @foreach($appearance['popular'] as $label)
                        <a href="{{ route('search', \App\Modules\Core\Appearance::search($label)) }}">{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if($figures['listings'] || $figures['companies'] || $figures['jobs'])
            <dl class="premium-figures" aria-label="Aktualne dane portalu">
                @foreach([
                    'listings'=>['Aktualne ogłoszenia','megaphone','search'],
                    'companies'=>['Lokalne firmy','building','companies.index'],
                    'jobs'=>['Aktywne zlecenia','clipboard','jobs.index'],
                ] as $key => [$label,$icon,$link])
                    @if($figures[$key])
                        <div>
                            <dt><x-ui.icon :name="$icon" :size="26" /><a href="{{ route($link) }}">{{ $label }}</a></dt>
                            <dd>{{ number_format($figures[$key], 0, ',', ' ') }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        @endif
    </div>
</section>
