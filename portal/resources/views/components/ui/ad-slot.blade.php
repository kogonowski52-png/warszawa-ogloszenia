@props(['placement', 'context' => []])
@php
    $ad = app(\App\Modules\Advertising\AdDelivery::class)->slot(request(), $placement, $context);
@endphp
@if($ad)
    <aside class="ad-slot ad-device-{{ $ad['device'] }} ad-format-{{ $ad['creative']->format }}" data-placement="{{ $placement }}" aria-label="Reklama"
        @if($ad['event']) data-ad-event="{{ $ad['event'] }}" data-ad-ticket="{{ $ad['token'] }}" data-ad-csrf="{{ csrf_token() }}" @endif>
        <div class="ad-disclosure">
            <span class="ad-label">Reklama</span><strong>{{ $ad['identity']['name'] }}</strong>
            @if($ad['identity']['payer'] !== $ad['identity']['name'])<span class="ad-payer">Finansuje {{ $ad['identity']['payer'] }}</span>@endif
            <a href="{{ route('ads.offer') }}#prywatnosc" aria-label="Informacje o reklamach i prywatności">Informacje</a>
        </div>
        <a class="ad-material" href="{{ $ad['click'] }}" rel="sponsored nofollow noreferrer">
            @if($ad['image'])
                <img src="{{ $ad['image'] }}" width="{{ $ad['creative']->width }}" height="{{ $ad['creative']->height }}" alt="{{ $ad['creative']->alt }}" loading="lazy" decoding="async">
            @endif
            @if($ad['creative']->format === 'native')
                <span class="ad-native-copy">
                    @if($ad['logo'])<img class="ad-native-logo" src="{{ $ad['logo'] }}" width="48" height="48" alt="" loading="lazy" decoding="async">@endif
                    <strong>{{ $ad['creative']->title }}</strong>
                    @if($ad['creative']->description)<span>{{ $ad['creative']->description }}</span>@endif
                    <span class="ad-cta">{{ $ad['creative']->cta }} <span aria-hidden="true">→</span></span>
                </span>
            @endif
        </a>
    </aside>
@endif
