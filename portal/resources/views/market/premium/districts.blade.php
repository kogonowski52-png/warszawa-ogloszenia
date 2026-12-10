@if($appearance['districts'])
    <section class="premium-districts" id="lokalizacje" aria-labelledby="places-title">
        <header class="premium-section-head">
            <h2 id="places-title"><x-ui.icon name="pin" /> Dzielnice Warszawy</h2>
            <a class="text-link" href="{{ route('catalog.locations') }}">Wszystkie lokalizacje <x-ui.icon name="arrow" :size="16" /></a>
        </header>
        <div class="premium-district-grid">
            @foreach($appearance['districts'] as $slug)
                @continue(!$locations->has($slug))
                <a class="premium-district" href="{{ route('catalog.location',$slug) }}">
                    <img src="{{ asset('assets/premium/district-'.$slug.'.webp') }}" width="360" height="202" alt="" loading="lazy" decoding="async">
                    <span><strong>{{ $locations->get($slug)->name }}</strong><small>{{ number_format($figures['districts'][$slug] ?? 0, 0, ',', ' ') }} ofert</small></span>
                </a>
            @endforeach
        </div>
        <p class="premium-image-credit">Ilustracje inspirowane dzielnicami Warszawy</p>
    </section>
@endif
