<x-ui.ad-slot placement="home-side">
    @if($appearance['marketing'])
        <aside class="premium-marketing" aria-labelledby="promote-title">
            <img src="{{ \App\Modules\Core\Appearance::mediaUrl($appearance['banner_media'] ?? null, 760) ?? asset($installation->id === 'warszawa' ? 'assets/premium/marketing.webp' : 'assets/ostroleka/river-small.webp') }}" width="480" height="370" alt="" loading="lazy">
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
