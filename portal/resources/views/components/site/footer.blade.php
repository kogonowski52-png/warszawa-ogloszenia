@php($appearance = \App\Modules\Core\Appearance::get())
@php($portalMenu = \App\Modules\Core\PortalMenu::class)
<footer class="site-footer premium-footer">
    <div class="wrap premium-footer-grid">
        <div class="premium-footer-brand">
            <a href="{{ rtrim(route('home'), '/') }}/" aria-label="{{ $appearance['brand_name'] }}, strona główna"><img src="{{ \App\Modules\Core\Appearance::mediaUrl($appearance['logo_media'] ?? null, 320) ?? asset(\App\Modules\Core\Appearance::logo(dark: true)) }}" alt="" width="174" height="50"></a>
            <p>{{ $appearance['footer'] }}</p>
            @if($email = ($appearance['contact_email'] ?? config('portal.contact_email')))<a href="mailto:{{ $email }}">{{ $email }}</a>@endif
            @if($appearance['social'])
                <nav aria-label="Media społecznościowe" class="premium-footer-social">
                    @foreach($appearance['social'] as $name=>$url)
                        <a href="{{ $url }}" rel="noreferrer">{{ \App\Modules\Core\Appearance::SOCIAL[$name] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        <div>
            <h2>Portal</h2>
            @if(($links = $portalMenu::links('portal')) !== null)
                <x-site.configured-links :$links />
            @else
            <a href="{{ route('search') }}">Ogłoszenia</a>
            <a href="{{ route('companies.index') }}">Firmy</a>
            <a href="{{ route('catalog.category','uslugi') }}">Usługi</a>
            <a href="{{ route('jobs.index') }}">Zlecenia</a>
            <a href="{{ route('categories') }}">Kategorie</a>
            @endif
        </div>
        <div>
            <h2>Dla użytkowników</h2>
            @if(($links = $portalMenu::links('users')) !== null)
                <x-site.configured-links :$links />
            @else
            <a href="{{ route('account') }}">Moje konto</a>
            <a href="{{ route('favorites') }}">Ulubione</a>
            <a href="{{ route('guest.index') }}">Moje ogłoszenia bez konta</a>
            <a href="{{ route('messages.index') }}">Wiadomości</a>
            <a href="{{ route('notifications.index') }}">Powiadomienia</a>
            <a href="{{ route('support.index') }}">Pomoc</a>
            @endif
        </div>
        <div>
            <h2>Dla firm</h2>
            @if(($links = $portalMenu::links('business')) !== null)
                <x-site.configured-links :$links />
            @else
            <a href="{{ route('business.index') }}">Dodaj firmę</a>
            <a href="{{ route('monetization.prices') }}">Pakiety i cennik</a>
            <a href="{{ route('ads.offer') }}">Reklama w serwisie</a>
            <a href="{{ route('business.index') }}">Strefa przedsiębiorcy</a>
            @endif
            @if($email)<a href="mailto:{{ $email }}">Kontakt biznesowy</a>@endif
        </div>
        <div>
            <h2>Informacje</h2>
            @if(($links = $portalMenu::links('info')) !== null)
                <x-site.configured-links :$links />
            @else
                <a href="{{ route('portal.about') }}">O portalu</a>
            @endif
            @php($legalDocs=\App\Modules\Cms\CmsLegal::account())
            @if(!empty($legalDocs['terms']['url']))<a href="{{ $legalDocs['terms']['url'] }}">Regulamin</a>@endif
            @if(!empty($legalDocs['privacy']['url']))<a href="{{ $legalDocs['privacy']['url'] }}">Polityka prywatności</a>@endif
            <a href="{{ route('cms.index','aktualnosci') }}">Aktualności</a>
            <a href="{{ route('privacy.center') }}">Centrum prywatności i cookies</a>
            @can('cms.access')<a href="{{ route('admin.cms.index') }}">Panel redakcyjny</a>@endcan
            @if($links === null)<a href="{{ route('portal.about') }}#dane">Prawa do danych</a>@endif
        </div>
        <div class="premium-footer-city">
            <img src="{{ asset($installation->id === 'warszawa' ? 'assets/premium/skyline.svg' : $installation->favicon) }}" width="145" height="74" alt="" loading="lazy">
            <div><strong>{{ $appearance['brand_name'] }}</strong><p>Ogłoszenia i usługi<br>blisko Ciebie</p></div>
        </div>
    </div>
    <div class="premium-footer-bottom"><div class="wrap">
        <p>© {{ now(config('portal.display_timezone'))->year }} {{ $appearance['brand_name'] }}</p>
        <a href="{{ route('catalog.locations') }}">{{ $installation->area }} <x-ui.icon name="pin" :size="15" /></a>
    </div></div>
</footer>
