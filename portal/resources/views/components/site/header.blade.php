@php
    $user = auth()->user();
    $badges = $user?->email_verified_at ? \App\Modules\Messaging\MessageViews::badges($user->id) : null;
    $brandSettings = \App\Modules\Core\Appearance::get();
    $portalMenu = \App\Modules\Core\PortalMenu::class;
@endphp
<header class="site-header premium-header">
    <div class="top-line premium-top">
        <div class="wrap premium-top-inner">
            <a class="premium-top-location" href="{{ route('catalog.locations') }}"><x-ui.icon name="pin" :size="15" /> {{ $installation->area }} <span aria-hidden="true">⌄</span></a>
            <span class="premium-top-intro">{{ config('portal.demo') ? 'Podgląd demonstracyjny' : 'Portal ogłoszeń, usług, firm i zleceń dla '.$installation->cityGenitive }}</span>
            <nav aria-label="Informacje o portalu">
                @if(($links = $portalMenu::links('utility')) !== null)
                    <x-site.configured-links :$links />
                @else
                <a href="{{ route('business.index') }}"><x-ui.icon name="crown" :size="14" /> Dla przedsiębiorców</a>
                <a href="{{ route('ads.offer') }}">Reklama w serwisie</a>
                <a href="{{ route('portal.about') }}#pomoc">Pomoc i kontakt</a>
                @endif
            </nav>
        </div>
    </div>
    <div class="wrap premium-main-nav">
        <a class="brand" href="{{ rtrim(route('home'), '/') }}/" aria-label="{{ $brandSettings['brand_name'] }}, strona główna">
            <img src="{{ \App\Modules\Core\Appearance::mediaUrl($brandSettings['logo_media'] ?? null, 320) ?? asset(\App\Modules\Core\Appearance::logo()) }}" alt="" width="174" height="50">
        </a>
        <nav class="premium-primary-nav" aria-label="Menu główne">
            <button type="button" class="catalog-nav-trigger premium-categories-button" aria-label="Otwórz megamenu kategorii" aria-haspopup="dialog" data-catalog-menu="{{ route('catalog.menu') }}">
                <x-ui.icon name="list" :size="18" /> Kategorie <span aria-hidden="true">⌄</span>
            </button>
            @if(($links = $portalMenu::links('main')) !== null)
                <x-site.configured-links :$links />
            @else
            <a href="{{ route('search') }}" @if(request()->routeIs('search', 'listing')) aria-current="page" @endif>Ogłoszenia</a>
            <a href="{{ route('companies.index') }}" @if(request()->routeIs('companies.index','companies.category','companies.location','companies.show')) aria-current="page" @endif>Firmy</a>
            <a href="{{ route('catalog.category','uslugi') }}">Usługi</a>
            <a href="{{ route('jobs.index') }}" @if(request()->routeIs('jobs.index','jobs.landing','jobs.show')) aria-current="page" @endif>Zlecenia</a>
            <a href="{{ route('monetization.prices') }}">Cennik</a>
            @endif
        </nav>
        <div class="premium-header-actions">
            <a class="premium-header-icon" href="{{ route('favorites') }}" aria-label="Ulubione"><x-ui.icon name="heart" :size="23" /><span>Ulubione</span></a>
            <nav aria-label="Wiadomości i powiadomienia" class="communication-links premium-activity"
                @if($badges !== null) data-communication-header="{{ route('messages.badges') }}" data-delay="{{ \App\Modules\Messaging\CommunicationSettings::get('header_seconds') }}" data-backoff="{{ \App\Modules\Messaging\CommunicationSettings::get('backoff_seconds') }}" @endif>
                @foreach(['messages'=>['messages.index','Wiadomości','chat'],'notifications'=>['notifications.index','Powiadomienia','bell']] as $type=>[$link,$label,$icon])
                    <a href="{{ route($link) }}" class="communication-shortcut premium-header-icon" aria-label="{{ $label }}" @if(request()->routeIs($type.'.*')) aria-current="page" @endif>
                        <x-ui.icon :name="$icon" :size="23" /><span>{{ $label }}</span>
                        @if($badges !== null)<span class="communication-count" data-communication-count="{{ $type }}" @if(!$badges[$type]) hidden @endif>{{ $badges[$type] > 99 ? '99+' : $badges[$type] }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <a class="premium-header-icon" href="{{ route($user ? 'account' : 'login') }}" aria-label="{{ $user ? 'Moje konto' : 'Zaloguj się' }}">
                <x-ui.icon name="user" :size="24" /><span>{{ $user ? 'Moje konto' : 'Zaloguj się' }}</span>
            </a>
            <a href="{{ route('jobs.start') }}" class="btn secondary premium-add-job"><x-ui.icon name="plus" :size="16" /> Dodaj zlecenie</a>
            <a href="{{ route('listings.start') }}" class="btn premium-gold premium-add-listing"><x-ui.icon name="plus" :size="16" /> Dodaj ogłoszenie</a>
        </div>
    </div>
    <dialog id="portal-catalog-menu" class="catalog-menu-dialog" aria-labelledby="catalog-menu-title">
        <header class="section-head"><h2 id="catalog-menu-title">Kategorie ogłoszeń</h2><button type="button" class="btn secondary" data-menu-close>Zamknij</button></header>
        @if($links = $portalMenu::links('categories'))
            <nav aria-label="Odnośniki do kategorii" class="premium-places-links"><x-site.configured-links :$links /></nav>
        @endif
        <div data-menu-content><p role="status">Ładowanie kategorii…</p></div>
        <a class="text-link" href="{{ route('categories') }}">Przejdź do katalogu kategorii</a>
    </dialog>
</header>
<nav class="mobile-nav premium-mobile" aria-label="Nawigacja mobilna">
    @if(($links = $portalMenu::links('mobile')) !== null)
        <x-site.configured-links :$links icons />
    @else
    <a href="{{ rtrim(route('home'), '/') }}/" @if(request()->routeIs('home')) aria-current="page" @endif><x-ui.icon name="home" /> Start</a>
    <a href="{{ route('search') }}" @if(request()->routeIs('search')) aria-current="page" @endif><x-ui.icon name="search" /> Szukaj</a>
    <a class="premium-mobile-create" href="{{ route('listings.start') }}"><x-ui.icon name="plus" /> Dodaj</a>
    <a href="{{ route('messages.index') }}" @if(request()->routeIs('messages.*')) aria-current="page" @endif><x-ui.icon name="chat" /> Wiadomości</a>
    <a href="{{ route($user ? 'account' : 'login') }}" @if(request()->routeIs('account*', 'login')) aria-current="page" @endif><x-ui.icon name="user" /> Konto</a>
    @endif
</nav>
