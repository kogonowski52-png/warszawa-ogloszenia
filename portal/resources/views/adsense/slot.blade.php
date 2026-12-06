@if($sense)
    <aside class="adsense-slot adsense-size-{{ $sense['height'] }} ad-device-{{ $sense['device'] }}"
        data-adsense-ticket="{{ $sense['ticket'] }}" data-adsense-url="{{ route('adsense.permit') }}"
        data-adsense-csrf="{{ csrf_token() }}" data-adsense-mode="{{ $sense['mode'] }}"
        data-adsense-consent="{{ $sense['localAllowed'] ? 'yes' : 'no' }}"
        @if($sense['cmp']) data-cmp-script="{{ $sense['cmp'] }}" data-cmp-id="{{ $sense['cmpId'] }}" @endif
        aria-label="Reklama" @if(! $sense['localAllowed'] && ! $ad) hidden @endif>
        <div data-adsense-placement hidden>
            <div class="ad-disclosure"><span class="ad-label">Reklama</span><a href="{{ route('privacy.center') }}">Ustawienia prywatności</a></div>
            <div data-adsense-unit></div>
        </div>
        @if($ad)<div data-adsense-fallback>@include('ads.material', ['ad' => $ad, 'placement' => $placement])</div>@endif
    </aside>
@endif
