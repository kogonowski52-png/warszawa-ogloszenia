@if($appearance['districts'])
    <section class="premium-districts" id="lokalizacje" aria-labelledby="places-title">
        <header class="premium-section-head">
            <h2 id="places-title"><x-ui.icon name="pin" /> {{ $block['heading'] ?? ($installation->id === 'warszawa' ? 'Dzielnice Warszawy' : $installation->area) }}</h2>
            <a class="text-link" href="{{ route('catalog.locations') }}">Wszystkie lokalizacje <x-ui.icon name="arrow" :size="16" /></a>
        </header>
        <div class="premium-district-grid">
            @foreach(array_slice($appearance['districts'], 0, (int) ($block['limit'] ?? 8)) as $slug)
                @continue(!$locations->has($slug))
                <a class="premium-district" href="{{ route('catalog.location',$slug) }}">
                    @php($customPhoto = \App\Modules\Core\Appearance::mediaUrl($appearance['location_media'][$slug] ?? null, 320))
                    @if($customPhoto !== null || $installation->id === 'warszawa')
                        @php($photo = $customPhoto ?? asset('assets/premium/district-'.$slug.'.webp'))
                        <img data-district-photo="{{ $photo }}" width="360" height="202" alt="" loading="lazy" decoding="async">
                        <noscript><img src="{{ $photo }}" width="360" height="202" alt="" loading="lazy" decoding="async"></noscript>
                    @endif
                    <span><strong>{{ $locations->get($slug)->name }}</strong><small>{{ number_format($figures['districts'][$slug] ?? 0, 0, ',', ' ') }} ofert</small></span>
                </a>
            @endforeach
        </div>
        @if($installation->id === 'warszawa')<p class="premium-image-credit">Ilustracje inspirowane dzielnicami Warszawy</p>@endif
    </section>
@endif
